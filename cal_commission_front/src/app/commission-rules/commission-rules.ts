import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';

export interface CommissionRuleItem {
  id: number;
  name: string;
  scope_type: 'global' | 'family' | 'product' | 'salesperson' | string;
  scope_id?: number | null;
  scope_label?: string;
  salesperson_id?: number | null;
  calculation_basis: 'revenue_ht' | 'margin' | 'quantity' | string;
  rate_or_amount: number;
  priority: number;
  starts_at: string;
  ends_at?: string | null;
  is_active: boolean;
}

interface RuleLookups {
  products?: { id: number; name: string; sku?: string }[];
  families?: { id: number; name: string }[];
  salespeople?: { id: number; full_name?: string; name?: string; code?: string }[];
}

interface RulesApiResponse {
  data?: CommissionRuleItem[];
  lookups?: RuleLookups;
}

@Component({
  selector: 'app-commission-rules',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  templateUrl: './commission-rules.html',
  styleUrl: './commission-rules.css',
})
export class CommissionRules implements OnInit {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/commission-rules';

  rules = signal<CommissionRuleItem[]>([]);
  products = signal<{ id: number; label: string }[]>([]);
  families = signal<{ id: number; label: string }[]>([]);
  salespeople = signal<{ id: number; label: string }[]>([]);

  isLoading = signal<boolean>(false);
  isSubmitting = signal<boolean>(false);
  editingId = signal<number | null>(null);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  filterScope = '';
  filterBasis = '';

  ruleForm = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.maxLength(255)]],
    scope_type: ['global', [Validators.required]],
    scope_id: [''],
    calculation_basis: ['revenue_ht', [Validators.required]],
    rate_or_amount: [2, [Validators.required, Validators.min(0)]],
    priority: [50, [Validators.required, Validators.min(1), Validators.max(9999)]],
    starts_at: [new Date().toISOString().slice(0, 10), [Validators.required]],
    ends_at: [''],
    is_active: [true],
  });

  ngOnInit(): void {
    this.loadRules();
  }

  onScopeTypeChange(): void {
    this.ruleForm.controls.scope_id.setValue('');
  }

  loadRules(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.filterScope) params = params.set('scope_type', this.filterScope);
    if (this.filterBasis) params = params.set('calculation_basis', this.filterBasis);

    this.http.get<RulesApiResponse>(this.apiUrl, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        this.rules.set(res.data ?? (Array.isArray(res) ? res : []));

        if (res.lookups?.products) {
          this.products.set(
            res.lookups.products.map((p) => ({
              id: p.id,
              label: p.sku ? `${p.sku} — ${p.name}` : p.name,
            }))
          );
        }
        if (res.lookups?.families) {
          this.families.set(
            res.lookups.families.map((f) => ({ id: f.id, label: f.name }))
          );
        }
        if (res.lookups?.salespeople) {
          this.salespeople.set(
            res.lookups.salespeople.map((s) => ({
              id: s.id,
              label: s.code ? `${s.code} — ${s.full_name || s.name}` : (s.full_name || s.name || `#${s.id}`),
            }))
          );
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(err?.error?.message || 'Impossible de charger les règles de commission.');
      },
    });
  }

  startEdit(rule: CommissionRuleItem): void {
    this.editingId.set(rule.id);
    this.errorMessage.set('');
    this.successMessage.set('');

    this.ruleForm.setValue({
      name: rule.name,
      scope_type: rule.scope_type || 'global',
      scope_id: rule.scope_id ? String(rule.scope_id) : '',
      calculation_basis: rule.calculation_basis || 'revenue_ht',
      rate_or_amount: Number(rule.rate_or_amount),
      priority: Number(rule.priority),
      starts_at: rule.starts_at ? rule.starts_at.slice(0, 10) : new Date().toISOString().slice(0, 10),
      ends_at: rule.ends_at ? rule.ends_at.slice(0, 10) : '',
      is_active: Boolean(rule.is_active),
    });
  }

  cancelEdit(): void {
    this.editingId.set(null);
    this.ruleForm.reset({
      name: '',
      scope_type: 'global',
      scope_id: '',
      calculation_basis: 'revenue_ht',
      rate_or_amount: 2,
      priority: 50,
      starts_at: new Date().toISOString().slice(0, 10),
      ends_at: '',
      is_active: true,
    });
  }

  onSubmit(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.ruleForm.invalid) {
      this.ruleForm.markAllAsTouched();
      return;
    }

    const raw = this.ruleForm.getRawValue();
    const scopeIdNum = raw.scope_type === 'global' || !raw.scope_id ? null : Number(raw.scope_id);

    const payload = {
      name: raw.name.trim(),
      scope_type: raw.scope_type,
      scope_id: scopeIdNum,
      salesperson_id: raw.scope_type === 'salesperson' ? scopeIdNum : null,
      calculation_basis: raw.calculation_basis,
      rate_or_amount: Number(raw.rate_or_amount),
      priority: Number(raw.priority),
      starts_at: raw.starts_at,
      ends_at: raw.ends_at || null,
      is_active: raw.is_active,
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
          res.message || (id ? 'Règle mise à jour.' : 'Règle ajoutée avec succès.')
        );
        this.cancelEdit();
        this.loadRules();
      },
      error: (err) => {
        this.isSubmitting.set(false);
        this.errorMessage.set(
          err?.error?.message || "Erreur lors de l'enregistrement de la règle."
        );
      },
    });
  }

  deleteRule(id: number): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    this.http.delete<{ message?: string }>(`${this.apiUrl}/${id}`).subscribe({
      next: (res) => {
        this.successMessage.set(res.message || 'Règle supprimée.');
        this.loadRules();
      },
      error: (err) => {
        this.errorMessage.set(err?.error?.message || 'Impossible de supprimer cette règle.');
      },
    });
  }

  basisLabel(basis: string): string {
    switch (basis) {
      case 'margin':
        return 'Marge (%)';
      case 'quantity':
        return 'Quantité (DH / unité)';
      default:
        return 'CA HT (%)';
    }
  }

  formatRate(rule: CommissionRuleItem): string {
    if (rule.calculation_basis === 'quantity') {
      return `${Number(rule.rate_or_amount).toFixed(2)} DH / unité`;
    }
    return `${Number(rule.rate_or_amount).toFixed(2)}%`;
  }
}