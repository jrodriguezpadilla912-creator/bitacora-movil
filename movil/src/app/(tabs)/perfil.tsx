import { useRouter } from 'expo-router';
import { useState } from 'react';

import { Boton, Campo, EncabezadoMarca, MensajeError, Pantalla, Tarjeta, Texto, Titulo } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { api, ApiError } from '@/lib/api';
import { useTema } from '@/lib/tema';
import type { Cliente } from '@/lib/tipos';

export default function Perfil() {
  const { cliente, salir, refrescar } = useSesion();
  const router = useRouter();
  const t = useTema();
  const [datos, setDatos] = useState({
    nombre: cliente?.nombre ?? '',
    telefono: cliente?.telefono ?? '',
    unidad: cliente?.unidad ?? '',
  });
  const [guardando, setGuardando] = useState(false);
  const [mensaje, setMensaje] = useState<string | null>(null);
  const [error, setError] = useState<ApiError | null>(null);

  if (!cliente) {
    return null;
  }

  const guardar = async () => {
    setGuardando(true);
    setMensaje(null);
    setError(null);
    try {
      await api.patch<{ data: Cliente }>('/yo', datos);
      await refrescar();
      setMensaje('Datos guardados.');
    } catch (e) {
      setError(e instanceof ApiError ? e : new ApiError('No se pudo guardar.', 0));
    } finally {
      setGuardando(false);
    }
  };

  const cerrarSesion = async () => {
    await salir();
    router.replace('/');
  };

  return (
    <Pantalla>
      <EncabezadoMarca />
      <Titulo chico>Mis datos</Titulo>
      <Texto suave>{cliente.email}</Texto>
      <Campo etiqueta="Nombre" value={datos.nombre} onChangeText={(v) => setDatos((d) => ({ ...d, nombre: v }))} error={error?.campo('nombre')} />
      <Campo etiqueta="Teléfono / WhatsApp" keyboardType="phone-pad" value={datos.telefono} onChangeText={(v) => setDatos((d) => ({ ...d, telefono: v }))} />
      <Campo etiqueta="Mi unidad" placeholder="Ej. Kenworth T680 2019" value={datos.unidad} onChangeText={(v) => setDatos((d) => ({ ...d, unidad: v }))} />
      {mensaje ? <Texto estilo={{ color: t.exito }}>{mensaje}</Texto> : null}
      <MensajeError mensaje={error && !error.campo('nombre') ? error.message : null} />
      <Boton titulo="Guardar cambios" alPresionar={guardar} cargando={guardando} />

      <Tarjeta>
        <Texto suave>Bitácora Móvil</Texto>
        <Texto suave>Tus datos solo los ve tu refaccionaria.</Texto>
      </Tarjeta>
      <Boton titulo="Cerrar sesión" variante="peligro" alPresionar={cerrarSesion} />
    </Pantalla>
  );
}
