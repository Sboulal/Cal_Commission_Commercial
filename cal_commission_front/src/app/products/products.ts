import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';

export interface ProductFamilyItem {
  id: number;
  name: string;
  default_commission_rate?: number;
}

export interface ProductItem {
  id: number;
  product_family_id?: number | null;
  family?: ProductFamilyItem | null;
  sku: string;
  name: string;
  reference_price_ht: number;
  reference_cost_ht: number;
  margin_amount?: number;
  margin_percent?: number;
  rotation_level: 'high' | 'medium' | 'low' | string;
  margin_level: 'high' | 'medium' | 'low' | string;
  default_commission_rate: number;
  is_active: boolean;
}

interface ProductsApiResponse {
  data?: ProductItem[];
  families?: ProductFamilyItem[];
}

@Component({
  selector: 'app-products',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  templateUrl: './products.html',
  styleUrl: './products.css',
})
export class Products implements OnInit {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/products';

  products = signal<ProductItem[]>([]);
  families = signal<ProductFamilyItem[]>([]);

  isLoading = signal<boolean>(false);
  isSubmitting = signal<boolean>(false);
  editingId = signal<number | null>(null);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  // Filtres
  searchTerm = '';
  filterRotation = '';
  filterMargin = '';

  productForm = this.fb.nonNullable.group({
    sku: ['', [Validators.required, Validators.maxLength(100)]],
    name: ['', [Validators.required, Validators.maxLength(255)]],
    product_family_id: [''],
    reference_price_ht: [0, [Validators.required, Validators.min(0)]],
    reference_cost_ht: [0, [Validators.min(0)]],
    rotation_level: ['medium', [Validators.required]],
    margin_level: ['medium', [Validators.required]],
    default_commission_rate: [2, [Validators.required, Validators.min(0), Validators.max(100)]],
    is_active: [true],
  });

  marginPreviewAmount = computed(() => {
    const price = Number(this.productForm.controls.reference_price_ht.value) || 0;
    const cost = Number(this.productForm.controls.reference_cost_ht.value) || 0;
    return Number((price - cost).toFixed(2));
  });

  marginPreviewPercent = computed(() => {
    const price = Number(this.productForm.controls.reference_price_ht.value) || 0;
    if (price <= 0) return 0;
    return Number(((this.marginPreviewAmount() / price) * 100).toFixed(1));
  });

  ngOnInit(): void {
    this.loadProducts();
  }

  loadProducts(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.searchTerm.trim()) params = params.set('search', this.searchTerm.trim());
    if (this.filterRotation) params = params.set('rotation_level', this.filterRotation);
    if (this.filterMargin) params = params.set('margin_level', this.filterMargin);

    this.http.get<ProductsApiResponse>(this.apiUrl, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        const list = res.data ?? (Array.isArray(res) ? res : []);
        this.products.set(list);
        if (res.families) {
          this.families.set(res.families);
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(err?.error?.message || 'Impossible de charger les produits.');
      },
    });
  }

  startEdit(product: ProductItem): void {
    this.editingId.set(product.id);
    this.errorMessage.set('');
    this.successMessage.set('');

    this.productForm.setValue({
      sku: product.sku,
      name: product.name,
      product_family_id: product.product_family_id ? String(product.product_family_id) : '',
      reference_price_ht: Number(product.reference_price_ht),
      reference_cost_ht: Number(product.reference_cost_ht ?? 0),
      rotation_level: product.rotation_level || 'medium',
      margin_level: product.margin_level || 'medium',
      default_commission_rate: Number(product.default_commission_rate),
      is_active: Boolean(product.is_active),
    });
  }

  cancelEdit(): void {
    this.editingId.set(null);
    this.productForm.reset({
      sku: '',
      name: '',
      product_family_id: '',
      reference_price_ht: 0,
      reference_cost_ht: 0,
      rotation_level: 'medium',
      margin_level: 'medium',
      default_commission_rate: 2,
      is_active: true,
    });
  }

  onSubmit(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.productForm.invalid) {
      this.productForm.markAllAsTouched();
      return;
    }

    const raw = this.productForm.getRawValue();
    const payload = {
      sku: raw.sku.trim().toUpperCase(),
      name: raw.name.trim(),
      product_family_id: raw.product_family_id ? Number(raw.product_family_id) : null,
      reference_price_ht: Number(raw.reference_price_ht),
      reference_cost_ht: Number(raw.reference_cost_ht || 0),
      rotation_level: raw.rotation_level,
      margin_level: raw.margin_level,
      default_commission_rate: Number(raw.default_commission_rate),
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
          res.message || (id ? 'Produit mis à jour.' : 'Produit ajouté avec succès.')
        );
        this.cancelEdit();
        this.loadProducts();
      },
      error: (err) => {
        this.isSubmitting.set(false);
        this.errorMessage.set(
          err?.error?.message ||
            err?.error?.errors?.sku?.[0] ||
            "Erreur lors de l'enregistrement du produit."
        );
      },
    });
  }

  deleteProduct(id: number): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    this.http.delete<{ message?: string }>(`${this.apiUrl}/${id}`).subscribe({
      next: (res) => {
        this.successMessage.set(res.message || 'Produit supprimé.');
        this.loadProducts();
      },
      error: (err) => {
        this.errorMessage.set(err?.error?.message || 'Impossible de supprimer ce produit.');
      },
    });
  }

  getMarginAmount(p: ProductItem): number {
    if (p.margin_amount !== undefined) return Number(p.margin_amount);
    return Number(((Number(p.reference_price_ht) || 0) - (Number(p.reference_cost_ht) || 0)).toFixed(2));
  }

  getMarginPercent(p: ProductItem): number {
    if (p.margin_percent !== undefined) return Number(p.margin_percent);
    const price = Number(p.reference_price_ht) || 0;
    if (price <= 0) return 0;
    return Number(((this.getMarginAmount(p) / price) * 100).toFixed(1));
  }

  levelLabel(level: string): string {
    switch (level) {
      case 'high':
        return 'Forte';
      case 'low':
        return 'Faible';
      default:
        return 'Moyenne';
    }
  }
}