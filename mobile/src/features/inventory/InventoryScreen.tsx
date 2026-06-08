import React from 'react';
import { View, Text, StyleSheet } from 'react-native';

export default function InventoryScreen() {
  return (
    <View style={styles.root}>
      <Text style={styles.h1}>Inventory</Text>
      <Text style={styles.muted}>Phase-1 build target. See docs/09-roadmap-and-mvp.md for scope.</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, padding: 24, backgroundColor: '#fff' },
  h1: { fontSize: 22, fontWeight: '700', marginBottom: 8 },
  muted: { color: '#6b7280' },
});
