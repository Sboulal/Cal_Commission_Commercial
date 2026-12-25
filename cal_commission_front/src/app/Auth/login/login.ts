import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../core/auth';

@Component({
  selector: 'app-login',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  templateUrl: './login.html',
  styleUrl: './login.css',
})
export class Login {
  private fb = inject(FormBuilder);
  private router = inject(Router);
  private authService = inject(AuthService);

  loginForm = this.fb.nonNullable.group({
    identifier: ['', [Validators.required]],
    password: ['', [Validators.required]],
    rememberMe: [false],
  });

  isLoading = false;
  errorMessage = '';
  infoMessage = '';

  isInvalid(controlName: 'identifier' | 'password'): boolean {
    const control = this.loginForm.get(controlName);
    return !!(control && control.invalid && (control.dirty || control.touched));
  }

  onForgotPassword(): void {
    this.errorMessage = '';
    this.infoMessage =
      'Contactez votre administrateur système pour réinitialiser votre mot de passe.';
  }

  onSubmit(): void {
    this.errorMessage = '';
    this.infoMessage = '';

    if (this.loginForm.invalid) {
      this.loginForm.markAllAsTouched();
      return;
    }

    const { identifier, password, rememberMe } = this.loginForm.getRawValue();
    this.isLoading = true;

    const payload = {
      email: identifier.trim(),
      identifier: identifier.trim(),
      password,
    };

    this.authService.login(payload, rememberMe).subscribe({
      next: () => {
        this.isLoading = false;
        this.router.navigate(['/dashboard']);
      },
      error: (err) => {
        this.isLoading = false;
        this.errorMessage =
          err?.error?.message ||
          err?.error?.errors?.email?.[0] ||
          'Identifiants incorrects.';
      },
    });
  }
}