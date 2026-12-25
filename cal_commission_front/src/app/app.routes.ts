import { Routes } from '@angular/router';
import { Login } from './Auth/login/login';
import { Register } from './Auth/register/register';
import { AppShell } from './app-shell/app-shell';
import { Dashboard } from './dashboard/dashboard';
import { Sales } from './sales/sales/sales';
import { Products } from './products/products';
import { CommissionRules } from './commission-rules/commission-rules';
import { Objectives } from './objectives/objectives';
import { Commissions } from './commissions/commissions';
import { Salespeople } from './salespeople/salespeople';
import { Account } from './account/account';
import { MyCommissions } from './my-commissions/my-commissions';

export const routes: Routes = [
  { path: 'login', component: Login },
  { path: 'register', component: Register },
  {
    path: '',
    component: AppShell,
    children: [
      { path: 'dashboard', component: Dashboard },
      // Routes مؤقتة باش تقدر تكليكي على أي lien في المنيو بلا ما يطلع 404
      { path: 'sales', component: Sales },
      { path: 'products', component: Products },
      { path: 'objectives', component: Objectives },
      { path: 'commission-rules', component: CommissionRules },
      { path: 'commissions', component: Commissions },
      { path: 'salespeople', component: Salespeople },
      { path: 'account', component: Account },
      { path: 'my-commissions', component: MyCommissions },

      { path: '', redirectTo: 'dashboard', pathMatch: 'full' },
    ],
  },
  { path: '**', redirectTo: 'dashboard' },
];