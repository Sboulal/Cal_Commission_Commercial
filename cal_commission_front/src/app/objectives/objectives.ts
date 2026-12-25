import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';

export interface ObjectiveRow {
  id: number;
  sales_period_id: number;
  period_label: string;
  salesperson_id: number;
  salesperson_name: string;
  product_id?: number | null;
  product_name?: string | null;
  metric_type: string;
  target_value: number;
  achieved_value: number;
  achievement_rate: number;
  bonus_type: 'fixed' | 'percentage' | string;
  bonus_value: number;
  bonus_amount: number;
  is_reached: boolean;
}

interface ObjectivesApiResponse {
  data?: ObjectiveRow[];
  lookups?: {
    periods?: { id: number; label?: string; year: number; month: number }[];
    salespeople?: { id: number; full_name?: string; name?: string; code?: string }[];
    products?: { id: number; name: string; sku?: string }[];
  };
}

@Component({
  selector: 'app-objectives',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  templateUrl: './objectives.html',
  styleUrl: './objectives.css',
})
export class Objectives implements OnInit {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/objectives';

  objectives = signal<ObjectiveRow[]>([]);
  periods = signal<{ id: number; label: string }[]>([]);
  salespeople = signal<{ id: number; label: string }[]>([]);
  products = signal<{ id: number; label: string }[]>([]);

  isLoading = signal<boolean>(false);
  isSubmitting = signal<boolean>(false);
  editingId = signal<number | null>(null);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  filterPeriodId = '';
  filterSalespersonId = '';
  filterMetricType = '';

  objectiveForm = this.fb.nonNullable.group({
    sales_period_id: ['', [Validators.required]],
    salesperson_id: ['', [Validators.required]],
    metric_type: ['revenue_ht', [Validators.required]],
    product_id: [''],
    target_value: [10000, [Validators.required, Validators.min(0.01)]],
    bonus_type: ['fixed', [Validators.required]],
    bonus_value: [500, [Validators.required, Validators.min(0)]],
  });

  ngOnInit(): void {
    this.loadObjectives();
  }

  loadObjectives(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.filterPeriodId) params = params.set('sales_period_id', this.filterPeriodId);
    if (this.filterSalespersonId) params = params.set('salesperson_id', this.filterSalespersonId);
    if (this.filterMetricType) params = params.set('metric_type', this.filterMetricType);

    this.http.get<ObjectivesApiResponse>(this.apiUrl, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        this.objectives.set(res.data ?? (Array.isArray(res) ? res : []));

        if (res.lookups?.periods) {
          this.periods.set(
            res.lookups.periods.map((p) => ({
              id: p.id,
              label: p.label || `${p.year}-${String(p.month).padStart(2, '0')}`,
            }))
          );
          if (!this.objectiveForm.controls.sales_period_id.value && this.periods().length) {
            this.objectiveForm.controls.sales_period_id.setValue(String(this.periods()[0].id));
          }
        }

        if (res.lookups?.salespeople) {
          this.salespeople.set(
            res.lookups.salespeople.map((s) => ({
              id: s.id,
              label: s.code ? `${s.code} — ${s.full_name || s.name}` : (s.full_name || s.name || `#${s.id}`),
            }))
          );
        }

        if (res.lookups?.products) {
          this.products.set(
            res.lookups.products.map((pr) => ({
              id: pr.id,
              label: pr.sku ? `${pr.sku} — ${pr.name}` : pr.name,
            }))
          );
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(err?.error?.message || 'Impossible de charger les objectifs.');
      },
    });
  }

  startEdit(row: ObjectiveRow): void {
    this.editingId.set(row.id);
    this.errorMessage.set('');
    this.successMessage.set('');

    this.objectiveForm.setValue({
      sales_period_id: String(row.sales_period_id),
      salesperson_id: String(row.salesperson_id),
      metric_type: row.metric_type,
      product_id: row.product_id ? String(row.product_id) : '',
      target_value: Number(row.target_value),
      bonus_type: row.bonus_type || 'fixed',
      bonus_value: Number(row.bonus_value),
    });
  }

  cancelEdit(): void {
    this.editingId.set(null);
    this.objectiveForm.reset({
      sales_period_id: this.periods()[0] ? String(this.periods()[0].id) : '',
      salesperson_id: '',
      metric_type: 'revenue_ht',
      product_id: '',
      target_value: 10000,
      bonus_type: 'fixed',
      bonus_value: 500,
    });
  }

  onSubmit(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.objectiveForm.invalid) {
      this.objectiveForm.markAllAsTouched();
      return;
    }

    const raw = this.objectiveForm.getRawValue();
    const payload = {
      sales_period_id: Number(raw.sales_period_id),
      salesperson_id: Number(raw.salesperson_id),
      metric_type: raw.metric_type,
      product_id: raw.product_id ? Number(raw.product_id) : null,
      target_value: Number(raw.target_value),
      bonus_type: raw.bonus_type,
      bonus_value: Number(raw.bonus_value),
    };

    this.isSubmitting.set(true);
    const id = this.editingId();

    const request$ = id
      ? this.http.put<{ message?: string }>(`${this.apiUrl}/${id}`, payload)
      : this.http.post<{ message?: string }>(this.apiUrl, payload);

    request$.subscribe({
      next: (res) => {
        this.isSubmitting.set(false);
        this.successMessage.set(
          res.message || (id ? 'Objectif mis à jour.' : 'Objectif ajouté avec succès.')
        );
        this.cancelEdit();
        this.loadObjectives();
      },
      error: (err) => {
        this.isSubmitting.set(false);
        this.errorMessage.set(
          err?.error?.message || "Erreur lors de l'enregistrement de l'objectif."
        );
      },
    });
  }

  deleteObjective(id: number): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    this.http.delete<{ message?: string }>(`${this.apiUrl}/${id}`).subscribe({
      next: (res) => {
        this.successMessage.set(res.message || 'Objectif supprimé.');
        this.loadObjectives();
      },
      error: (err) => {
        this.errorMessage.set(err?.error?.message || 'Impossible de supprimer cet objectif.');
      },
    });
  }

  metricLabel(metric: string): string {
    switch (metric) {
      case 'margin':
        return 'Marge réalisée';
      case 'quantity':
        return 'Volume vendu';
      case 'strategic_product':
        return 'Produit stratégique';
      case 'new_clients':
        return 'Nouveaux clients';
      default:
        return 'Chiffre d’affaires HT';
    }
  }

  formatBonusRule(row: ObjectiveRow): string {
    return row.bonus_type === 'percentage'
      ? `${Number(row.bonus_value).toFixed(2)}% du réalisé`
      : `${Number(row.bonus_value).toFixed(2)} DH fixe`;
  }
}