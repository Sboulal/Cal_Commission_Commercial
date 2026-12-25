import { Component, OnInit, inject, signal,computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';


export interface DashboardSummary {
  chiffre_affaires: number;
  marge_realisee: number;
  commissions_calculees: number;
  commissions_validees: number;
  taux_objectif: number;
}

export interface ProductPerformance {
  product_name: string;
  quantity: number;
  ca: number;
  commission: number;
}

export interface SalespersonPerformance {
  salesperson_id: number;
  salesperson_name: string;
  ca: number;
  objective_target: number;
  achievement_rate: number;
  commission_calculated: number;
  commission_validated: number;
  status: 'Validée' | 'En attente' | string;
}

export interface DashboardApiResponse {
  summary?: Partial<DashboardSummary>;
  by_product?: ProductPerformance[];
  by_salesperson?: SalespersonPerformance[];
  salespeople?: { id: number; name: string }[];
  products?: { id: number; name: string }[];
}

@Component({
  selector: 'app-dashboard',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.css',
})
export class Dashboard implements OnInit {
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/dashboard';

  isAdmin = signal<boolean>(true);
  isLoading = signal<boolean>(false);
  errorMessage = signal<string>('');

  // Filtres
  selectedPeriod = '';
  selectedSalespersonId = '';
  selectedProductId = '';

  salespeople: { id: number; name: string }[] = [];
  products: { id: number; name: string }[] = [];

  summary = signal<DashboardSummary>({
    chiffre_affaires: 0,
    marge_realisee: 0,
    commissions_calculees: 0,
    commissions_validees: 0,
    taux_objectif: 0,
  });

 byProduct = signal<ProductPerformance[]>([]);
  bySalesperson = signal<SalespersonPerformance[]>([]);

  maxQty = computed(() =>
    Math.max(1, ...this.byProduct().map((p) => p.quantity))
  );

ngOnInit(): void {
  this.detectRole();
  this.loadDashboard();
}
private detectRole(): void {
  const raw =
    localStorage.getItem('auth_user') ?? sessionStorage.getItem('auth_user');
  if (!raw) return;
  try {
    const parsed = JSON.parse(raw);
    this.isAdmin.set((parsed?.role || '').toLowerCase() === 'admin');
  } catch {
    this.isAdmin.set(false);
  }
}
  loadDashboard(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.selectedPeriod) {
      params = params.set('period', this.selectedPeriod);
    }
//     if (typeof res.is_admin === 'boolean') {
//   this.isAdmin.set(res.is_admin);
// }
    if (this.selectedSalespersonId) {
      params = params.set('salesperson_id', this.selectedSalespersonId);
    }
    if (this.selectedProductId) {
      params = params.set('product_id', this.selectedProductId);
    }

    this.http.get<DashboardApiResponse>(this.apiUrl, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);

        this.summary.set({
          chiffre_affaires: Number(res.summary?.chiffre_affaires ?? 0),
          marge_realisee: Number(res.summary?.marge_realisee ?? 0),
          commissions_calculees: Number(res.summary?.commissions_calculees ?? 0),
          commissions_validees: Number(res.summary?.commissions_validees ?? 0),
          taux_objectif: Number(res.summary?.taux_objectif ?? 0),
        });

        this.byProduct.set(res.by_product ?? []);
        this.bySalesperson.set(res.by_salesperson ?? []);

        if (res.salespeople?.length) {
          this.salespeople = res.salespeople;
        }
        if (res.products?.length) {
          this.products = res.products;
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(
          err?.error?.message || 'Impossible de charger les données du tableau de bord.'
        );
      },
    });
  }

  resetFilters(): void {
    this.selectedPeriod = '';
    this.selectedSalespersonId = '';
    this.selectedProductId = '';
    this.loadDashboard();
  }

  exportCsv(): void {
    const rows = this.bySalesperson();
    if (!rows.length) {
      return;
    }

    const headers = [
      'Commercial',
      'CA (DH)',
      'Objectif (DH)',
      'Atteinte (%)',
      'Commission calculée (DH)',
      'Commission validée (DH)',
      'Statut',
    ];

    const csvLines = [
      headers.join(';'),
      ...rows.map((r) =>
        [
          `"${r.salesperson_name}"`,
          r.ca,
          r.objective_target,
          r.achievement_rate,
          r.commission_calculated,
          r.commission_validated,
          `"${r.status}"`,
        ].join(';')
      ),
    ];

    const blob = new Blob(['\uFEFF' + csvLines.join('\n')], {
      type: 'text/csv;charset=utf-8;',
    });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `commissions-dashboard${this.selectedPeriod ? '-' + this.selectedPeriod : ''}.csv`;
    link.click();
    URL.revokeObjectURL(url);
  }
} 