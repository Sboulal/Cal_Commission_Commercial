import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import {
  AbstractControl,
  FormBuilder,
  ReactiveFormsModule,
  ValidationErrors,
  Validators,
} from '@angular/forms';
import { HttpClient } from '@angular/common/http';
import { Router, RouterLink } from '@angular/router';
import { AuthService } from '../../core/auth';

interface RegisterResponse {
  token?: string;
  message?: string;
  user?: {
    id: number;
    name: string;
    email: string;
    role?: string;
  };
}

function passwordMatchValidator(group: AbstractControl): ValidationErrors | null {
  const password = group.get('password')?.value;
  const confirmPassword = group.get('confirmPassword')?.value;

  if (!password || !confirmPassword) {
    return null;
  }

  return password === confirmPassword ? null : { passwordMismatch: true };
}

@Component({
  selector: 'app-register',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, RouterLink],
  templateUrl: './register.html',
  styleUrl: './register.css',
})
export class Register {
  private fb = inject(FormBuilder);
  private http = inject(HttpClient);
  private router = inject(Router);
  private authService = inject(AuthService);
  private readonly apiUrl = 'http://51.178.87.234:8103/api/register';

  registerForm = this.fb.nonNullable.group(
    {
      name: ['', [Validators.required, Validators.minLength(2)]],
      email: ['', [Validators.required, Validators.email]],
      password: ['', [Validators.required, Validators.minLength(8)]],
      confirmPassword: ['', [Validators.required]],
      acceptTerms: [false, [Validators.requiredTrue]],
    },
    { validators: passwordMatchValidator }
  );

  isLoading = false;
  errorMessage = '';
  infoMessage = '';

  isInvalid(controlName: 'name' | 'email' | 'password' | 'confirmPassword' | 'acceptTerms'): boolean {
    const control = this.registerForm.get(controlName);
    return !!(control && control.invalid && (control.dirty || control.touched));
  }

  isPasswordMismatch(): boolean {
    const confirmControl = this.registerForm.get('confirmPassword');
    return !!(
      this.registerForm.hasError('passwordMismatch') &&
      confirmControl &&
      (confirmControl.dirty || confirmControl.touched)
    );
  }

  onSubmit(): void {
    this.errorMessage = '';
    this.infoMessage = '';

    if (this.registerForm.invalid) {
      this.registerForm.markAllAsTouched();
      return;
    }

    const { name, email, password } = this.registerForm.getRawValue();
    this.isLoading = true;

    const payload = {
      name: name.trim(),
      email: email.trim(),
      password,
      password_confirmation: password,
    };

  this.authService.register(payload).subscribe({
  next: (res) => {
    this.isLoading = false;
    if (res.token) {
      this.router.navigate(['/dashboard']);
    } else {
      this.infoMessage = res.message || 'Compte créé avec succès. Vous pouvez vous connecter.';
      this.router.navigate(['/login']);
    }
  },
  error: (err) => {
    this.isLoading = false;
    this.errorMessage =
      err?.error?.message ||
      err?.error?.errors?.email?.[0] ||
      "Impossible de créer le compte pour le moment.";
  },
});
  }
}