import { Link, Redirect, useRouter } from 'expo-router';
import { useState } from 'react';
import { Pressable, View } from 'react-native';

import { Boton, Campo, EncabezadoMarca, MensajeError, Pantalla, Texto } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { ApiError } from '@/lib/api';
import { useTema } from '@/lib/tema';

export default function Entrar() {
  const { negocio, entrar, cambiarNegocio } = useSesion();
  const router = useRouter();
  const t = useTema();
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [enviando, setEnviando] = useState(false);

  if (!negocio) {
    return <Redirect href="/codigo" />;
  }

  const enviar = async () => {
    setEnviando(true);
    setError(null);
    try {
      await entrar(email.trim(), password);
      router.replace('/(tabs)/inicio');
    } catch (e) {
      setError(e instanceof ApiError ? (e.campo('email') ?? e.message) : 'No pudimos iniciar sesión.');
    } finally {
      setEnviando(false);
    }
  };

  return (
    <Pantalla>
      <View style={{ flex: 1, justifyContent: 'center', gap: 16 }}>
        <EncabezadoMarca subtitulo="Inicia sesión para agendar y ver tu membresía" />
        <Campo etiqueta="Correo" keyboardType="email-address" autoCapitalize="none" autoComplete="email" value={email} onChangeText={setEmail} />
        <Campo etiqueta="Contraseña" secureTextEntry autoComplete="password" value={password} onChangeText={setPassword} onSubmitEditing={enviar} />
        <MensajeError mensaje={error} />
        <Boton titulo="Entrar" alPresionar={enviar} cargando={enviando} />
        <Link href="/registro" asChild>
          <Pressable accessibilityRole="link" style={{ padding: 8 }}>
            <Texto estilo={{ textAlign: 'center', color: t.primario, fontWeight: '600' }}>¿Primera vez? Crea tu cuenta</Texto>
          </Pressable>
        </Link>
        <Pressable accessibilityRole="button" onPress={async () => { await cambiarNegocio(); router.replace('/codigo'); }} style={{ padding: 8 }}>
          <Texto suave estilo={{ textAlign: 'center' }}>¿No es tu refaccionaria? Cambiar código</Texto>
        </Pressable>
      </View>
    </Pantalla>
  );
}
