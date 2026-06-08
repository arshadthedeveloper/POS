import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import {
  LayoutDashboard, Receipt, Package, Boxes, Users, UserCog, BarChart3,
  Settings, CreditCard, ShoppingCart, ShieldCheck, LogOut, Menu, Bell,
} from 'lucide-react';
import { useAuthStore } from '@/lib/auth';
import { cn } from '@/lib/cn';
import { useState } from 'react';

const nav = [
  { to: '/dashboard',         icon: LayoutDashboard, label: 'Dashboard' },
  { to: '/pos',               icon: ShoppingCart,    label: 'POS' },
  { to: '/orders',            icon: Receipt,         label: 'Orders' },
  { to: '/catalog/products',  icon: Package,         label: 'Products' },
  { to: '/catalog/categories',icon: Package,         label: 'Categories' },
  { to: '/inventory',         icon: Boxes,           label: 'Inventory' },
  { to: '/customers',         icon: Users,           label: 'Customers' },
  { to: '/employees',         icon: UserCog,         label: 'Employees' },
  { to: '/reports',           icon: BarChart3,       label: 'Reports' },
  { to: '/billing',           icon: CreditCard,      label: 'Billing' },
  { to: '/settings',          icon: Settings,        label: 'Settings' },
  { to: '/admin',             icon: ShieldCheck,     label: 'Super-admin', superOnly: true },
];

export default function AppLayout() {
  const navigate = useNavigate();
  const { user, clear } = useAuthStore();
  const [open, setOpen] = useState(true);

  return (
    <div className="grid min-h-screen grid-rows-[auto_1fr] lg:grid-cols-[auto_1fr] lg:grid-rows-[auto_1fr]">
      {/* Topbar */}
      <header className="col-span-full flex h-14 items-center gap-3 border-b bg-background/95 px-4 backdrop-blur">
        <button onClick={() => setOpen((v) => !v)} className="lg:hidden">
          <Menu className="size-5" />
        </button>
        <Link to="/dashboard" className="font-semibold tracking-tight">
          MyPOS <span className="text-muted-foreground">/ {user?.tenant.subdomain}</span>
        </Link>
        <div className="ml-auto flex items-center gap-3">
          <button title="Notifications" className="rounded-md p-2 hover:bg-muted"><Bell className="size-4" /></button>
          <div className="hidden text-sm text-muted-foreground md:block">{user?.email}</div>
          <button
            onClick={() => { clear(); navigate('/login'); }}
            className="flex items-center gap-1 rounded-md px-2 py-1 text-sm hover:bg-muted"
          >
            <LogOut className="size-4" /> Sign out
          </button>
        </div>
      </header>

      {/* Sidebar */}
      <aside
        className={cn(
          'border-r bg-muted/40 lg:w-64',
          open ? 'block' : 'hidden lg:block',
        )}
      >
        <nav className="flex flex-col gap-0.5 p-2">
          {nav.map(({ to, icon: Icon, label, superOnly }) => {
            if (superOnly && !user?.roles.includes('super_admin')) return null;
            return (
              <NavLink
                key={to}
                to={to}
                className={({ isActive }) =>
                  cn(
                    'flex items-center gap-3 rounded-md px-3 py-2 text-sm transition',
                    isActive ? 'bg-primary text-primary-foreground' : 'hover:bg-muted',
                  )
                }
              >
                <Icon className="size-4" />
                {label}
              </NavLink>
            );
          })}
        </nav>
      </aside>

      {/* Main */}
      <main className="overflow-y-auto p-6">
        <Outlet />
      </main>
    </div>
  );
}
