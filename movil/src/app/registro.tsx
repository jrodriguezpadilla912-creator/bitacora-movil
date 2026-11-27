import { Redirect, useRouter } from 'expo-router';
import { useState } from 'react';

import { Boton, Campo, EncabezadoMarca, MensajeError, Pantalla } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { ApiError } from '@/lib/api';

export default function Registro() {
  const { negocio, registrarse } = useSesion();
  const router = useRouter();
  const [datos, setDatos] = useState({ nombre: '', email: '', telefono: '', unidad: '', password: '', password_confirmation: '' });
  const [error, setError] = useState<ApiError | null>(null);
  const [enviando, setEnviando] = useState(false);

  if (!negocio) {
    return <Redirect href="/codigo" />;
  }

  const cambiar = (campo: keyof typeof datos) => (valor: string) => setDatos((d) => ({ ...d, [campo]: valor }));

  const enviar = async () => {
    setEnviando(true);
    setError(null);
    try {
      await registrarse({ ...datos, email: datos.email.trim() });
      router.replace('/(tabs)/inicio');
    } catch (e) {
      setError(e instanceof ApiError ? e : new ApiError('No pudimos crear tu cuenta.', 0));
    } finally {
      setEnviando(false);
    }
  };

  return (
    <Pantalla>
      <EncabezadoMarca subtitulo="Crea tu cuenta de cliente" />
      <Campo etiqueta="Nombre" autoComplete="name" value={datos.nombre} onChangeText={cambiar('nombre')} error={error?.campo('nombre')} />
      <Campo etiqueta="Correo" keyboardType="email-address" autoCapitalize="none" autoComplete="email" value={datos.email} onChangeText={cambiar('email')} error={error?.campo('email')} />
      <Campo etiqueta="Teléfono / WhatsApp (opcional)" keyboardType="phone-pad" value={datos.telefono} onChangeText={cambiar('telefono')} error={error?.campo('telefono')} />
      <Campo etiqueta="Tu unidad (opcional)" placeholder="Ej. Kenworth T680 2019" value={datos.unidad} onChangeText={cambiar('unidad')} />
      <Campo etiqueta="Contraseña (mínimo 8)" secureTextEntry autoComplete="new-password" value={datos.password} onChangeText={cambiar('password')} error={error?.campo('password')} />
      <Campo etiqueta="Confirma tu contraseña" secureTextEntry autoComplete="new-password" value={datos.password_confirmation} onChangeText={cambiar('password_confirmation')} />
      <MensajeError mensaje={error && Object.keys(error.errores).length === 0 ? error.message : null} />
      <Boton titulo="Crear cuenta" alPresionar={enviar} cargando={enviando} />
      <Boton titulo="Ya tengo cuenta" variante="secundario" alPresionar={() => router.back()} />
    </Pantalla>
  );
}
