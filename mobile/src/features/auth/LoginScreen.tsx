import React, { useState } from 'react';
import { View, Text, TextInput, Pressable, ActivityIndicator, StyleSheet, Alert } from 'react-native';
import { api } from '@/lib/api';
import { useAuth } from './useAuth';

export default function LoginScreen() {
  const [email, setEmail] = useState('owner@demo.test');
  const [password, setPassword] = useState('password');
  const [loading, setLoading] = useState(false);
  const set = useAuth((s) => s.set);

  const submit = async () => {
    setLoading(true);
    try {
      const { data } = await api.post('/auth/login', { email, password, device_name: 'mobile' });
      set(data.data.token, data.data.user);
    } catch (e: any) {
      Alert.alert('Sign-in failed', e?.response?.data?.title ?? 'Please check your credentials.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <View style={styles.root}>
      <Text style={styles.title}>MyPOS</Text>
      <Text style={styles.subtitle}>Sign in</Text>

      <TextInput
        autoCapitalize="none"
        keyboardType="email-address"
        value={email}
        onChangeText={setEmail}
        placeholder="Email"
        style={styles.input}
      />
      <TextInput
        secureTextEntry
        value={password}
        onChangeText={setPassword}
        placeholder="Password"
        style={styles.input}
      />

      <Pressable onPress={submit} style={styles.button} disabled={loading}>
        {loading ? <ActivityIndicator color="#fff" /> : <Text style={styles.buttonText}>Sign in</Text>}
      </Pressable>
    </View>
  );
}

const styles = StyleSheet.create({
  root: { flex: 1, padding: 24, justifyContent: 'center', backgroundColor: '#fff' },
  title: { fontSize: 32, fontWeight: '700', textAlign: 'center', marginBottom: 4 },
  subtitle: { textAlign: 'center', color: '#6b7280', marginBottom: 24 },
  input: { borderWidth: 1, borderColor: '#e5e7eb', borderRadius: 8, padding: 12, marginBottom: 12 },
  button: { backgroundColor: '#0ea5e9', borderRadius: 8, padding: 14, marginTop: 8 },
  buttonText: { color: '#fff', textAlign: 'center', fontWeight: '600' },
});
