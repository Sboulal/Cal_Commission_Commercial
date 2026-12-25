import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpClient, HttpHeaders, HttpParams } from '@angular/common/http';

export interface SaleItem {
  id: number;
  sale_date: string;
  salesperson_id: number;
  product_id: number;
  sales_period_id?: number;
  client_name: string;
  quantity: number;
  unit_price_ht: number;
  unit_cost_ht?: number;
  total_ht: number;
  invoice_ref?: string | null;
  status: string;
  cancel_reason?: string | null;
  salesperson?: { id: number; full_name?: string; name?: string };
  product?: { id: number; name: string; sku?: string };
}

export interface LookupOption {
  id: number;
  label: string;
  price?: number;
  cost?: number;
}

@Component({
  selector: 'app-sales',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  templateUrl: './sales.html',
  styleUrl: './sales.css',
})
export class Sales implements OnInit {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api';

  private get jsonHeaders(): HttpHeaders {
    const token = localStorage.getItem('token'); // à adapter selon ton système d'auth
    let headers = new HttpHeaders({ Accept: 'application/json' });
    if (token) {
      headers = headers.set('Authorization', `Bearer ${token}`);
    }
    return headers;
  }

  sales = signal<SaleItem[]>([]);
  salespeople = signal<LookupOption[]>([]);
  products = signal<LookupOption[]>([]);

  isLoading = signal<boolean>(false);
  isSubmitting = signal<boolean>(false);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  // Filtres
  filterSalespersonId = '';
  filterProductId = '';
  filterStatus = '';

  // Zone d'annulation
  cancellingSaleId = signal<number | null>(null);
  cancelReason = '';

  saleForm = this.fb.nonNullable.group({
    sale_date: [new Date().toISOString().slice(0, 10), [Validators.required]],
    salesperson_id: ['', [Validators.required]],
    product_id: ['', [Validators.required]],
    client_name: ['', [Validators.required, Validators.minLength(2)]],
    quantity: [1, [Validators.required, Validators.min(1)]],
    unit_price_ht: [0, [Validators.required, Validators.min(0.01)]],
    unit_cost_ht: [0, [Validators.min(0)]],
    invoice_ref: [''],
  });

  computedTotalHt = computed(() => {
    const q = Number(this.saleForm.controls.quantity.value) || 0;
    const p = Number(this.saleForm.controls.unit_price_ht.value) || 0;
    return Number((q * p).toFixed(2));
  });

  ngOnInit(): void {
    this.loadLookups();
    this.loadSales();
  }

  onProductChange(): void {
    const prodId = Number(this.saleForm.controls.product_id.value);
    const found = this.products().find((p) => p.id === prodId);
    if (found) {
      if (found.price !== undefined) {
        this.saleForm.controls.unit_price_ht.setValue(found.price);
      }
      if (found.cost !== undefined) {
        this.saleForm.controls.unit_cost_ht.setValue(found.cost);
      }
    }
  }

  loadLookups(): void {
    this.http
      .get<{ data?: any[] }>(`${this.apiUrl}/salespeople`, { headers: this.jsonHeaders })
      .subscribe({
        next: (res) => {
          const list = res.data ?? (Array.isArray(res) ? res : []);
          this.salespeople.set(
            list.map((s) => ({
              id: s.id,
              label: s.full_name || s.name || `Commercial #${s.id}`,
            }))
          );
        },
        error: () => {},
      });

    this.http
      .get<{ data?: any[] }>(`${this.apiUrl}/products`, { headers: this.jsonHeaders })
      .subscribe({
        next: (res) => {
          const list = res.data ?? (Array.isArray(res) ? res : []);
          this.products.set(
            list.map((p) => ({
              id: p.id,
              label: p.sku ? `${p.sku} — ${p.name}` : p.name,
              price: p.reference_price_ht !== undefined ? Number(p.reference_price_ht) : undefined,
              cost: p.reference_cost_ht !== undefined ? Number(p.reference_cost_ht) : undefined,
            }))
          );
        },
        error: () => {},
      });
  }

  loadSales(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.filterSalespersonId) params = params.set('salesperson_id', this.filterSalespersonId);
    if (this.filterProductId) params = params.set('product_id', this.filterProductId);
    if (this.filterStatus) params = params.set('status', this.filterStatus);

    this.http
      .get<{ data?: SaleItem[] }>(`${this.apiUrl}/sales`, {
        params,
        headers: this.jsonHeaders,
      })
      .subscribe({
        next: (res) => {
          this.isLoading.set(false);
          this.sales.set(res.data ?? (Array.isArray(res) ? res : []));
        },
        error: (err) => {
          this.isLoading.set(false);
          this.errorMessage.set(err?.error?.message || 'Impossible de charger les ventes.');
        },
      });
  }

  onSubmitSale(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.saleForm.invalid) {
      this.saleForm.markAllAsTouched();
      this.errorMessage.set('Veuillez vérifier les champs obligatoires du formulaire.');
      return;
    }

    const raw = this.saleForm.getRawValue();
    const payload = {
      sale_date: raw.sale_date,
      salesperson_id: Number(raw.salesperson_id),
      product_id: Number(raw.product_id),
      client_name: raw.client_name.trim(),
      quantity: Number(raw.quantity),
      unit_price_ht: Number(raw.unit_price_ht),
      unit_cost_ht: Number(raw.unit_cost_ht || 0),
      total_ht: this.computedTotalHt(),
      invoice_ref: raw.invoice_ref.trim() || null,
    };

    this.isSubmitting.set(true);
    this.http
      .post<{ message?: string }>(`${this.apiUrl}/sales`, payload, { headers: this.jsonHeaders })
      .subscribe({
        next: (res) => {
          this.isSubmitting.set(false);
          this.successMessage.set(res.message || 'Vente enregistrée et commission calculée.');
          this.saleForm.patchValue({
            client_name: '',
            quantity: 1,
            invoice_ref: '',
          });
          this.loadSales();
        },
        error: (err) => {
          this.isSubmitting.set(false);
          this.errorMessage.set(
            err?.error?.message || "Erreur lors de l'enregistrement de la vente."
          );
        },
      });
  }

  openCancel(saleId: number): void {
    this.cancellingSaleId.set(saleId);
    this.cancelReason = '';
  }

  closeCancel(): void {
    this.cancellingSaleId.set(null);
    this.cancelReason = '';
  }

  confirmCancel(saleId: number): void {
    if (!this.cancelReason.trim() || this.cancelReason.trim().length < 3) {
      this.errorMessage.set("Veuillez indiquer un motif d'annulation (au moins 3 caractères).");
      return;
    }

    this.errorMessage.set('');
    this.successMessage.set('');
    this.isSubmitting.set(true);

    this.http
      .post<{ message?: string }>(
        `${this.apiUrl}/sales/${saleId}/cancel`,
        { cancel_reason: this.cancelReason.trim() },
        { headers: this.jsonHeaders }
      )
      .subscribe({
        next: (res) => {
          this.isSubmitting.set(false);
          this.successMessage.set(res.message || 'Vente annulée avec succès.');
          this.closeCancel();
          this.loadSales();
        },
        error: (err) => {
          this.isSubmitting.set(false);
          this.errorMessage.set(err?.error?.message || "Impossible d'annuler cette vente.");
        },
      });
  }

  getSalespersonName(sale: SaleItem): string {
    return sale.salesperson?.full_name || sale.salesperson?.name || `#${sale.salesperson_id}`;
  }

  getProductName(sale: SaleItem): string {
    return sale.product?.name || `Produit #${sale.product_id}`;
  }
}