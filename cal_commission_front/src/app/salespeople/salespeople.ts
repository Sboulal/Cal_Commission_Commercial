import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormsModule, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpClient, HttpParams } from '@angular/common/http';

export interface SalespersonItem {
  id: number;
  code: string;
  full_name: string;
  phone?: string | null;
  status: 'active' | 'inactive' | string;
  hired_at?: string | null;
  sales_count?: number;
  user_email?: string | null;
  assigned_rules?: string[];
}

interface SalespeopleApiResponse {
  data?: SalespersonItem[];
}

@Component({
  selector: 'app-salespeople',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, FormsModule],
  templateUrl: './salespeople.html',
  styleUrl: './salespeople.css',
})
export class Salespeople implements OnInit {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/salespeople';

  salespeople = signal<SalespersonItem[]>([]);
  isLoading = signal<boolean>(false);
  isSubmitting = signal<boolean>(false);
  editingId = signal<number | null>(null);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  searchTerm = '';
  filterStatus = '';

  salespersonForm = this.fb.nonNullable.group({
    code: ['', [Validators.required, Validators.maxLength(50)]],
    full_name: ['', [Validators.required, Validators.maxLength(255)]],
    phone: [''],
    status: ['active', [Validators.required]],
    hired_at: [new Date().toISOString().slice(0, 10), [Validators.required]],
  });

  ngOnInit(): void {
    this.loadSalespeople();
  }

  loadSalespeople(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    let params = new HttpParams();
    if (this.searchTerm.trim()) params = params.set('search', this.searchTerm.trim());
    if (this.filterStatus) params = params.set('status', this.filterStatus);

    this.http.get<SalespeopleApiResponse>(this.apiUrl, { params }).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        this.salespeople.set(res.data ?? (Array.isArray(res) ? res : []));
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(
          err?.error?.message || 'Impossible de charger la liste des commerciaux.'
        );
      },
    });
  }

  startEdit(sp: SalespersonItem): void {
    this.editingId.set(sp.id);
    this.errorMessage.set('');
    this.successMessage.set('');

    this.salespersonForm.setValue({
      code: sp.code,
      full_name: sp.full_name,
      phone: sp.phone || '',
      status: sp.status || 'active',
      hired_at: sp.hired_at ? sp.hired_at.slice(0, 10) : new Date().toISOString().slice(0, 10),
    });
  }

  cancelEdit(): void {
    this.editingId.set(null);
    this.salespersonForm.reset({
      code: '',
      full_name: '',
      phone: '',
      status: 'active',
      hired_at: new Date().toISOString().slice(0, 10),
    });
  }

  onSubmit(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.salespersonForm.invalid) {
      this.salespersonForm.markAllAsTouched();
      return;
    }

    const raw = this.salespersonForm.getRawValue();
    const payload = {
      code: raw.code.trim().toUpperCase(),
      full_name: raw.full_name.trim(),
      phone: raw.phone.trim() || null,
      status: raw.status,
      hired_at: raw.hired_at,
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
          res.message || (id ? 'Commercial mis à jour.' : 'Commercial ajouté avec succès.')
        );
        this.cancelEdit();
        this.loadSalespeople();
      },
      error: (err) => {
        this.isSubmitting.set(false);
        this.errorMessage.set(
          err?.error?.message ||
            err?.error?.errors?.code?.[0] ||
            "Erreur lors de l'enregistrement du commercial."
        );
      },
    });
  }

  deleteSalesperson(id: number): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    this.http.delete<{ message?: string }>(`${this.apiUrl}/${id}`).subscribe({
      next: (res) => {
        this.successMessage.set(res.message || 'Action effectuée.');
        this.loadSalespeople();
      },
      error: (err) => {
        this.errorMessage.set(err?.error?.message || 'Impossible de supprimer ce commercial.');
      },
    });
  }
}