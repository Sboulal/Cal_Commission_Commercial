import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterOutlet } from '@angular/router';
import { Sidebarmenu } from '../sidebarmenu/sidebarmenu'; // bddel l-chemin ila kan b7al hakda awla ../sidebarmenu/sidebarmenu

export interface ShellUser {
  id?: number;
  name?: string;
  email?: string;
  role?: 'admin' | 'commercial' | string;
}

@Component({
  selector: 'app-shell',
  standalone: true,
  imports: [CommonModule, RouterOutlet, Sidebarmenu],
  templateUrl: './app-shell.html',
  styleUrl: './app-shell.css',
})
export class AppShell implements OnInit {
  currentUser: ShellUser | null = null;
private loadUser(): void {
  const rawUser =
    localStorage.getItem('auth_user') ?? sessionStorage.getItem('auth_user');

  if (!rawUser) {
    this.currentUser = null;
    return;
  }

  try {
    this.currentUser = JSON.parse(rawUser) as ShellUser;
  } catch {
    this.currentUser = null;
  }
}
 ngOnInit(): void {
  this.loadUser();
}
}