import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { HttpClient } from '@angular/common/http';

export interface AccountProfile {
  id: number;
  name: string;
  email: string;
  role: string;
  is_active: boolean;
  salesperson_id?: number | null;
  created_at?: string | null;
  salesperson?: {
    id: number;
    code?: string;
    full_name?: string;
    phone?: string;
    status?: string;
    hired_at?: string;
  } | null;
}

interface AccountApiResponse {
  message?: string;
  user?: AccountProfile;
}

@Component({
  selector: 'app-account',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  templateUrl: './account.html',
  styleUrl: './account.css',
})
export class Account implements OnInit {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/account';

  profile = signal<AccountProfile | null>(null);
  isLoading = signal<boolean>(false);
  isSavingProfile = signal<boolean>(false);
  isSavingPassword = signal<boolean>(false);
  errorMessage = signal<string>('');
  successMessage = signal<string>('');

  profileForm = this.fb.nonNullable.group({
    name: ['', [Validators.required, Validators.minLength(2), Validators.maxLength(255)]],
    email: ['', [Validators.required, Validators.email, Validators.maxLength(255)]],
  });

  passwordForm = this.fb.nonNullable.group({
    current_password: ['', [Validators.required]],
    password: ['', [Validators.required, Validators.minLength(8)]],
    password_confirmation: ['', [Validators.required]],
  });

  ngOnInit(): void {
    this.loadAccount();
  }

  private syncStoredUser(user: AccountProfile): void {
    const rawLocal = localStorage.getItem('auth_user');
    const rawSession = sessionStorage.getItem('auth_user');
    const targetStorage = rawSession ? sessionStorage : localStorage;

    try {
      const existing = JSON.parse(rawSession || rawLocal || '{}');
      targetStorage.setItem(
        'auth_user',
        JSON.stringify({
          ...existing,
          id: user.id,
          name: user.name,
          email: user.email,
          role: user.role,
          salesperson_id: user.salesperson_id ?? null,
        })
      );
    } catch {
      targetStorage.setItem('auth_user', JSON.stringify(user));
    }
  }

  loadAccount(): void {
    this.isLoading.set(true);
    this.errorMessage.set('');

    this.http.get<AccountApiResponse>(this.apiUrl).subscribe({
      next: (res) => {
        this.isLoading.set(false);
        if (res.user) {
          this.profile.set(res.user);
          this.profileForm.setValue({
            name: res.user.name,
            email: res.user.email,
          });
          this.syncStoredUser(res.user);
        }
      },
      error: (err) => {
        this.isLoading.set(false);
        this.errorMessage.set(
          err?.error?.message || 'Impossible de charger les informations du compte.'
        );
      },
    });
  }

  onSaveProfile(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.profileForm.invalid) {
      this.profileForm.markAllAsTouched();
      return;
    }

    this.isSavingProfile.set(true);
    const payload = {
      name: this.profileForm.controls.name.value.trim(),
      email: this.profileForm.controls.email.value.trim(),
    };

    this.http.put<AccountApiResponse>(`${this.apiUrl}/profile`, payload).subscribe({
      next: (res) => {
        this.isSavingProfile.set(false);
        this.successMessage.set(res.message || 'Profil mis à jour.');
        if (res.user) {
          this.profile.set(res.user);
          this.syncStoredUser(res.user);
        }
      },
      error: (err) => {
        this.isSavingProfile.set(false);
        this.errorMessage.set(
          err?.error?.message ||
            err?.error?.errors?.email?.[0] ||
            'Erreur lors de la mise à jour du profil.'
        );
      },
    });
  }

  onSavePassword(): void {
    this.errorMessage.set('');
    this.successMessage.set('');

    if (this.passwordForm.invalid) {
      this.passwordForm.markAllAsTouched();
      return;
    }

    const raw = this.passwordForm.getRawValue();
    if (raw.password !== raw.password_confirmation) {
      this.errorMessage.set('La confirmation du mot de passe ne correspond pas.');
      return;
    }

    this.isSavingPassword.set(true);
    this.http.put<AccountApiResponse>(`${this.apiUrl}/password`, raw).subscribe({
      next: (res) => {
        this.isSavingPassword.set(false);
        this.successMessage.set(res.message || 'Mot de passe modifié.');
        this.passwordForm.reset({
          current_password: '',
          password: '',
          password_confirmation: '',
        });
      },
      error: (err) => {
        this.isSavingPassword.set(false);
        this.errorMessage.set(
          err?.error?.message ||
            err?.error?.errors?.password?.[0] ||
            'Erreur lors du changement de mot de passe.'
        );
      },
    });
  }
}