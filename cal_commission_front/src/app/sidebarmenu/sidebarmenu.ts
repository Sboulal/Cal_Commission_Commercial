import {
  Component,
  EventEmitter,
  Input,
  OnChanges,
  Output,
  SimpleChanges,
  computed,
  inject,
  signal,
} from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router, RouterLink, RouterLinkActive } from '@angular/router';

export type MenuIcon =
  | 'dashboard'
  | 'sales'
  | 'products'
  | 'objectives'
  | 'rules'
  | 'commissions'
  | 'salespeople'
  | 'account';

export interface MenuItem {
  label: string;
  route: string;
  icon: MenuIcon;
  roles?: ('admin' | 'commercial')[];
  badgeDot?: boolean;
  section: 'main' | 'admin';
}

@Component({
  selector: 'app-sidebarmenu',
  standalone: true,
  imports: [CommonModule, RouterLink, RouterLinkActive],
  templateUrl: './sidebarmenu.html',
  styleUrl: './sidebarmenu.css',
})
export class Sidebarmenu implements OnChanges {
  private router = inject(Router);

  @Input() userRole: 'admin' | 'commercial' | string = 'commercial';
  @Input() userName = 'Utilisateur';
  @Output() logoutEvent = new EventEmitter<void>();

  private roleSignal = signal<string>('commercial');
  isPinned = signal<boolean>(true);
  isHovered = signal<boolean>(false);

  isExpanded = computed(() => this.isPinned() || this.isHovered());

  private allItems: MenuItem[] = [
    {
      label: 'Tableau de bord',
      route: '/dashboard',
      icon: 'dashboard',
      section: 'main',
    },
    {
      label: 'Ventes',
      route: '/sales',
      icon: 'sales',
      section: 'main',
    },
    {
      label: 'Produits & marges',
      route: '/products',
      icon: 'products',
      roles: ['admin'],
      section: 'main',
    },
    {
      label: 'Objectifs & primes',
      route: '/objectives',
      icon: 'objectives',
      badgeDot: true,
      section: 'main',
    },
    {
      label: 'Mes commissions',
      route: '/my-commissions',
      icon: 'commissions',
      roles: ['commercial'],
      section: 'main',
    },
    {
      label: 'Règles commission',
      route: '/commission-rules',
      icon: 'rules',
      roles: ['admin'],
      section: 'admin',
    },
    {
      label: 'Validation & paie',
      route: '/commissions',
      icon: 'commissions',
      roles: ['admin'],
      section: 'admin',
    },
    {
      label: 'Commerciaux',
      route: '/salespeople',
      icon: 'salespeople',
      roles: ['admin'],
      section: 'admin',
    },
    {
      label: 'Mon compte',
      route: '/account',
      icon: 'account',
      section: 'admin',
    },
  ];

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['userRole']) {
      this.roleSignal.set((this.userRole || 'commercial').toLowerCase());
    }
  }

  mainItems = computed(() => {
    const role = this.roleSignal() as 'admin' | 'commercial';
    return this.allItems.filter(
      (item) => item.section === 'main' && (!item.roles || item.roles.includes(role))
    );
  });

  adminItems = computed(() => {
    const role = this.roleSignal() as 'admin' | 'commercial';
    return this.allItems.filter(
      (item) => item.section === 'admin' && (!item.roles || item.roles.includes(role))
    );
  });

  togglePin(): void {
    this.isPinned.update((v) => !v);
  }

  onLogout(): void {
    this.logoutEvent.emit();
    localStorage.removeItem('auth_token');
    localStorage.removeItem('auth_user');
    sessionStorage.removeItem('auth_token');
    sessionStorage.removeItem('auth_user');
    this.router.navigate(['/login']);
  }
}