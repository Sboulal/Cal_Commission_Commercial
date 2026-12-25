import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';

export interface MyCommissionItem {
  id: number;
  sale_date: string;
  invoice_ref?: string | null;
  client_name: string;
  product_name: string;
  period_label: string;
  quantity: number;
  total_ht: number;
  commission_amount: number;
  is_validated: boolean;
  status: string;
}

export interface MyCommissionSummary {
  ca_ht: number;
  commissions_total: number;
  commissions_validated: number;
  commissions_pending: number;
}

interface MyCommissionsApiResponse {
  periods?: { id: number; label: string; is_validated: boolean }[];
  summary?: MyCommissionSummary;
  items?: MyCommissionItem[];
  message?: string;
}

@Component({
  selector: 'app-my-commissions',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './my-commissions.html',
  styleUrl: './my-commissions.css',
})
export class MyCommissions implements OnInit {
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/my-commissions';

  periods = signal<{ id: number; label: string; is_validated: boolean }[]>([]);
  items = signal<MyCommissionItem[]>([]);
  summary = signal<MyCommissionSummary>({
    ca_ht: 0,
    commissions_total: 0,
    commissions_validated: 0,
    commissions_pending: 0,
  });

  selectedPeriodId = '';
  validationStatus = '';
  isLoading = signal<boolean>(false);
  errorMessage = signal<string>('');
  infoMessage = signal<string>('');

  ngOnInit(): void {
    this.loadMyCommissions();
  }

  loadMyCommissions(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');
    this.infoMessage.set('');

    let params = new HttpParams();
    if (this.selectedPeriodId) params = params.set('sales_period_id', this.selectedPeriodId);
    if (this.validationStatus) params = params.set('validation_status', this.validationStatus);

    this.http.get<MyCommissionsApiResponse>(this.apiUrl, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        this.periods.set(res.periods ?? []);
        this.items.set(res.items ?? []);
        if (res.message) {
          this.infoMessage.set(res.message);
        }
        if (res.summary) {
          this.summary.set({
            ca_ht: Number(res.summary.ca_ht ?? 0),
            commissions_total: Number(res.summary.commissions_total ?? 0),
            commissions_validated: Number(res.summary.commissions_validated ?? 0),
            commissions_pending: Number(res.summary.commissions_pending ?? 0),
          });
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(
          err?.error?.message || 'Impossible de charger vos commissions.'
        );
      },
    });
  }

  resetFilters(): void {
    this.selectedPeriodId = '';
    this.validationStatus = '';
    this.loadMyCommissions();
  }
}