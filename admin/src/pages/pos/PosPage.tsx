import { useMemo, useState } from 'react';
import { useQuery, useMutation } from '@tanstack/react-query';
import { api } from '@/lib/api';
import { money } from '@/lib/cn';
import { Search, Plus, Minus, X, CreditCard } from 'lucide-react';

type Variant = {
  id: number; sku: string; barcode?: string; price: number;
  product: { id: number; name: string; category_id?: number | null };
};

type Line = { variant: Variant; qty: number; discount: number };

export default function PosPage() {
  const [q, setQ] = useState('');
  const [cart, setCart] = useState<Line[]>([]);
  const [taxRate] = useState(0.08); // demo

  const { data: products } = useQuery<{ data: Variant[] }>({
    queryKey: ['pos', 'products', q],
    queryFn: () => api.get('/products', { params: { 'filter[search]': q, per_page: 24, include: 'variants' } }).then((r) => r.data),
  });

  const subtotal  = useMemo(() => cart.reduce((s, l) => s + l.variant.price * l.qty - l.discount, 0), [cart]);
  const tax       = useMemo(() => +(subtotal * taxRate).toFixed(2), [subtotal, taxRate]);
  const total     = subtotal + tax;

  const add = (v: Variant) =>
    setCart((c) => {
      const i = c.findIndex((l) => l.variant.id === v.id);
      if (i >= 0) {
        const next = c.slice();
        next[i] = { ...next[i], qty: next[i].qty + 1 };
        return next;
      }
      return [...c, { variant: v, qty: 1, discount: 0 }];
    });

  const inc = (i: number) => setCart((c) => c.map((l, idx) => (idx === i ? { ...l, qty: l.qty + 1 } : l)));
  const dec = (i: number) => setCart((c) => c.flatMap((l, idx) => (idx === i ? (l.qty - 1 <= 0 ? [] : [{ ...l, qty: l.qty - 1 }]) : [l])));
  const rm  = (i: number) => setCart((c) => c.filter((_, idx) => idx !== i));

  const charge = useMutation({
    mutationFn: () =>
      api.post('/orders', {
        outlet_id: 1,
        register_id: 1,
        type: 'pos',
        items: cart.map((l) => ({ variant_id: l.variant.id, qty: l.qty, unit_price: l.variant.price, discount: l.discount })),
        payments: [{ method: 'cash', amount: total }],
      }),
    onSuccess: () => setCart([]),
  });

  return (
    <div className="grid h-[calc(100vh-7rem)] grid-cols-[1fr_24rem] gap-4">
      <section className="flex flex-col rounded-xl border bg-background">
        <div className="flex items-center gap-2 border-b p-3">
          <Search className="size-4 text-muted-foreground" />
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Scan barcode or search…"
            className="flex-1 bg-transparent text-sm outline-none"
            autoFocus
          />
        </div>
        <div className="grid grid-cols-2 gap-3 overflow-y-auto p-3 sm:grid-cols-3 lg:grid-cols-4">
          {(products?.data ?? []).map((v) => (
            <button
              key={v.id}
              onClick={() => add(v)}
              className="rounded-lg border p-3 text-left hover:border-primary hover:shadow-sm"
            >
              <div className="line-clamp-2 text-sm font-medium">{v.product.name}</div>
              <div className="mt-1 text-xs text-muted-foreground">{v.sku}</div>
              <div className="mt-2 font-semibold">{money(v.price)}</div>
            </button>
          ))}
        </div>
      </section>

      <aside className="flex flex-col rounded-xl border bg-background">
        <div className="border-b p-3 text-sm font-medium">Cart</div>
        <ul className="flex-1 divide-y overflow-y-auto">
          {cart.length === 0 && <li className="p-4 text-sm text-muted-foreground">Cart is empty</li>}
          {cart.map((l, i) => (
            <li key={l.variant.id} className="flex items-center gap-2 p-3 text-sm">
              <div className="flex-1">
                <div className="font-medium">{l.variant.product.name}</div>
                <div className="text-xs text-muted-foreground">{money(l.variant.price)} each</div>
              </div>
              <div className="flex items-center gap-1">
                <button onClick={() => dec(i)} className="rounded border p-1 hover:bg-muted"><Minus className="size-3" /></button>
                <span className="w-6 text-center">{l.qty}</span>
                <button onClick={() => inc(i)} className="rounded border p-1 hover:bg-muted"><Plus className="size-3" /></button>
              </div>
              <div className="w-16 text-right font-medium">{money(l.variant.price * l.qty - l.discount)}</div>
              <button onClick={() => rm(i)} className="rounded p-1 text-muted-foreground hover:bg-muted">
                <X className="size-3" />
              </button>
            </li>
          ))}
        </ul>

        <div className="space-y-1 border-t p-3 text-sm">
          <Row label="Subtotal" value={money(subtotal)} />
          <Row label={`Tax (${(taxRate * 100).toFixed(0)}%)`} value={money(tax)} />
          <Row label="Total" value={money(total)} className="text-base font-semibold" />
        </div>

        <button
          onClick={() => cart.length && charge.mutate()}
          disabled={!cart.length || charge.isPending}
          className="m-3 flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-3 font-medium text-primary-foreground disabled:opacity-50"
        >
          <CreditCard className="size-4" /> {charge.isPending ? 'Charging…' : `Charge ${money(total)}`}
        </button>
      </aside>
    </div>
  );
}

function Row({ label, value, className = '' }: { label: string; value: string; className?: string }) {
  return (
    <div className={`flex justify-between ${className}`}>
      <span className="text-muted-foreground">{label}</span>
      <span>{value}</span>
    </div>
  );
}
