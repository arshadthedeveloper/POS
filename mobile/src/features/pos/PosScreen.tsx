import React, { useMemo, useState } from 'react';
import { View, Text, FlatList, TextInput, Pressable, StyleSheet, Alert } from 'react-native';
import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import { Outbox } from '@/lib/syncEngine';

type Variant = { id: number; sku: string; price: number; product: { name: string } };
type Line = { v: Variant; qty: number };

export default function PosScreen() {
  const [q, setQ] = useState('');
  const [cart, setCart] = useState<Line[]>([]);

  const { data } = useQuery<{ data: Variant[] }>({
    queryKey: ['products', q],
    queryFn: () => api.get('/products', { params: { 'filter[search]': q, per_page: 24 } }).then((r) => r.data),
  });

  const total = useMemo(() => cart.reduce((s, l) => s + l.v.price * l.qty, 0), [cart]);

  const add = (v: Variant) =>
    setCart((c) => {
      const i = c.findIndex((l) => l.v.id === v.id);
      if (i >= 0) {
        const next = c.slice();
        next[i] = { v, qty: next[i].qty + 1 };
        return next;
      }
      return [...c, { v, qty: 1 }];
    });

  const charge = async () => {
    const payload = {
      outlet_id: 1,
      register_id: 1,
      type: 'pos',
      items: cart.map((l) => ({ variant_id: l.v.id, qty: l.qty, unit_price: l.v.price })),
      payments: [{ method: 'cash', amount: total }],
    };

    try {
      await api.post('/orders', payload);
      setCart([]);
      Alert.alert('Done', 'Sale recorded.');
    } catch {
      // offline: queue
      Outbox.enqueue({
        endpoint: '/orders',
        method: 'POST',
        payload,
        idempotencyKey:
          typeof globalThis.crypto?.randomUUID === 'function'
            ? globalThis.crypto.randomUUID()
            : `${Date.now()}-${Math.random().toString(16).slice(2)}`,
      });
      setCart([]);
      Alert.alert('Offline', 'Sale saved and will sync when online.');
    }
  };

  return (
    <View style={styles.root}>
      <TextInput value={q} onChangeText={setQ} placeholder="Scan or search" style={styles.search} />

      <FlatList
        data={data?.data ?? []}
        keyExtractor={(v) => String(v.id)}
        numColumns={2}
        contentContainerStyle={{ padding: 8 }}
        renderItem={({ item }) => (
          <Pressable onPress={() => add(item)} style={styles.tile}>
            <Text style={styles.tileName} numberOfLines={2}>{item.product.name}</Text>
            <Text style={styles.tilePrice}>${item.price.toFixed(2)}</Text>
          </Pressable>
        )}
      />

      <View style={styles.cartBar}>
        <Text style={styles.cartLine}>{cart.reduce((n, l) => n + l.qty, 0)} items</Text>
        <Text style={styles.cartTotal}>${total.toFixed(2)}</Text>
        <Pressable onPress={charge} disabled={!cart.length} style={[styles.charge, !cart.length && { opacity: 0.5 }]}>
          <Text style={styles.chargeText}>Charge</Text>
        </Pressable>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, backgroundColor: '#fff' },
  search: { borderBottomWidth: 1, borderColor: '#e5e7eb', padding: 12 },
  tile: { flex: 1, margin: 6, padding: 12, borderWidth: 1, borderColor: '#e5e7eb', borderRadius: 8 },
  tileName: { fontWeight: '500' },
  tilePrice: { marginTop: 6, fontSize: 16, fontWeight: '700' },
  cartBar: { flexDirection: 'row', alignItems: 'center', borderTopWidth: 1, borderColor: '#e5e7eb', padding: 12 },
  cartLine: { color: '#6b7280' },
  cartTotal: { marginLeft: 'auto', marginRight: 12, fontSize: 18, fontWeight: '700' },
  charge: { backgroundColor: '#0ea5e9', borderRadius: 8, paddingVertical: 12, paddingHorizontal: 20 },
  chargeText: { color: '#fff', fontWeight: '700' },
});
