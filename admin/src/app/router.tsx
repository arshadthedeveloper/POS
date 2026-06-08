import { createBrowserRouter, Navigate } from 'react-router-dom';
import AppLayout from '@/components/layout/AppLayout';
import LoginPage from '@/pages/auth/LoginPage';
import DashboardPage from '@/pages/dashboard/DashboardPage';
import PosPage from '@/pages/pos/PosPage';
import OrdersPage from '@/pages/sales/OrdersPage';
import ProductsPage from '@/pages/catalog/ProductsPage';
import CategoriesPage from '@/pages/catalog/CategoriesPage';
import InventoryPage from '@/pages/inventory/InventoryPage';
import CustomersPage from '@/pages/customers/CustomersPage';
import EmployeesPage from '@/pages/employees/EmployeesPage';
import ReportsPage from '@/pages/reports/ReportsPage';
import SettingsPage from '@/pages/settings/SettingsPage';
import BillingPage from '@/pages/billing/BillingPage';
import SuperAdminPage from '@/pages/admin/SuperAdminPage';
import { RequireAuth } from '@/lib/auth';

export const router = createBrowserRouter([
  { path: '/login', element: <LoginPage /> },
  {
    path: '/',
    element: (
      <RequireAuth>
        <AppLayout />
      </RequireAuth>
    ),
    children: [
      { index: true, element: <Navigate to="/dashboard" replace /> },
      { path: 'dashboard', element: <DashboardPage /> },
      { path: 'pos', element: <PosPage /> },
      { path: 'orders', element: <OrdersPage /> },
      { path: 'catalog/products', element: <ProductsPage /> },
      { path: 'catalog/categories', element: <CategoriesPage /> },
      { path: 'inventory', element: <InventoryPage /> },
      { path: 'customers', element: <CustomersPage /> },
      { path: 'employees', element: <EmployeesPage /> },
      { path: 'reports', element: <ReportsPage /> },
      { path: 'settings', element: <SettingsPage /> },
      { path: 'billing', element: <BillingPage /> },
      { path: 'admin', element: <SuperAdminPage /> },
    ],
  },
  { path: '*', element: <Navigate to="/" replace /> },
]);
