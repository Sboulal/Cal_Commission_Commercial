import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';

export interface PeriodOption {
  id: number;
  label: string;
  year: number;
  month: number;
  status: string;
  is_validated: boolean;
}

export interface CommissionPayrollRow {
  salesperson_id: number;
  salesperson_name: string;
  sales_count: number;
  ca_ht: number;
  commission_amount: number;
  bonus_amount: number;
  total_payable: number;
  status: 'validated' | 'calculated' | string;
}

export interface PayrollTotals {
  ca_ht: number;
  commissions_calculees: number;
  primes: number;
  total_a_payer: number;
}

interface ValidationApiResponse {
  periods?: PeriodOption[];
  selected_period?: PeriodOption | null;
  rows?: CommissionPayrollRow[];
  totals?: PayrollTotals;
}

@Component({
  selector: 'app-commissions',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './commissions.html',
  styleUrl: './commissions.css',
})
export class Commissions implements OnInit {
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/commissions';

  periods = signal<PeriodOption[]>([]);
  selectedPeriod = signal<PeriodOption | null>(null);
  rows = signal<CommissionPayrollRow[]>([]);
  totals = signal<PayrollTotals>({
    ca_ht: 0,
    commissions_calculees: 0,
    primes: 0,
    total_a_payer: 0,
  });

  selectedPeriodId = '';
  isLoading = signal<boolean>(false);
  isBusy = signal<boolean>(false);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  ngOnInit(): void {
    this.loadValidation();
  }

  loadValidation(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.selectedPeriodId) {
      params = params.set('sales_period_id', this.selectedPeriodId);
    }

    this.http.get<ValidationApiResponse>(`${this.apiUrl}/validation`, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        this.periods.set(res.periods ?? []);
        this.selectedPeriod.set(res.selected_period ?? null);
        this.rows.set(res.rows ?? []);

        if (res.selected_period?.id && !this.selectedPeriodId) {
          this.selectedPeriodId = String(res.selected_period.id);
        }

        if (res.totals) {
          this.totals.set({
            ca_ht: Number(res.totals.ca_ht ?? 0),
            commissions_calculees: Number(res.totals.commissions_calculees ?? 0),
            primes: Number(res.totals.primes ?? 0),
            total_a_payer: Number(res.totals.total_a_payer ?? 0),
          });
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(
          err?.error?.message || 'Impossible de charger les données de validation.'
        );
      },
    });
  }

  recalculatePeriod(): void {
    const periodId = this.selectedPeriod()?.id;
    if (!periodId) return;

    this.errorMessage.set('');
    this.successMessage.set('');
    this.isBusy.set(true);

    this.http.post<{ message?: string }>(`${this.apiUrl}/periods/${periodId}/recalculate`, {}).subscribe({
      next: (res) => {
        this.isBusy.set(false);
        this.successMessage.set(res.message || 'Recalcul effectué.');
        this.loadValidation();
      },
      error: (err) => {
        this.isBusy.set(false);
        this.errorMessage.set(err?.error?.message || 'Erreur lors du recalcul.');
      },
    });
  }

  validatePeriod(): void {
    const period = this.selectedPeriod();
    if (!period || period.is_validated) return;

    this.errorMessage.set('');
    this.successMessage.set('');
    this.isBusy.set(true);

    this.http.post<{ message?: string }>(`${this.apiUrl}/periods/${period.id}/validate`, {}).subscribe({
      next: (res) => {
        this.isBusy.set(false);
        this.successMessage.set(res.message || 'Période validée avec succès.');
        this.loadValidation();
      },
      error: (err) => {
        this.isBusy.set(false);
        this.errorMessage.set(err?.error?.message || 'Erreur lors de la validation.');
      },
    });
  }

  exportPayrollCsv(): void {
    const list = this.rows();
    if (!list.length) return;

    const periodLabel = this.selectedPeriod()?.label || 'periode';
    const headers = [
      'Période',
      'Commercial',
      'Nb ventes',
      'CA HT (DH)',
      'Commission (DH)',
      'Prime (DH)',
      'Total à verser (DH)',
      'Statut',
    ];

    const lines = [
      headers.join(';'),
      ...list.map((r) =>
        [
          `"${periodLabel}"`,
          `"${r.salesperson_name}"`,
          r.sales_count,
          r.ca_ht,
          r.commission_amount,
          r.bonus_amount,
          r.total_payable,
          r.status === 'validated' ? 'Validée' : 'Calculée',
        ].join(';')
      ),
    ];

    const blob = new Blob(['\uFEFF' + lines.join('\n')], {
      type: 'text/csv;charset=utf-8;',
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `paie-commissions-${periodLabel}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  }
}