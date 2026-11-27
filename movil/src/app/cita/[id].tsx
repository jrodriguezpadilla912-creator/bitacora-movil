import { useLocalSearchParams, useRouter } from 'expo-router';
import { useState } from 'react';
import { Alert, Platform } from 'react-native';

import { Boton, Cargando, Insignia, MensajeError, Pantalla, Tarjeta, Texto, Titulo } from '@/componentes/ui';
import { useSesion } from '@/contexto/Sesion';
import { api, ApiError } from '@/lib/api';
import { dinero, fechaLarga, hora } from '@/lib/fechas';
import { colorEstadoCita, useTema } from '@/lib/tema';
import type { Cita } from '@/lib/tipos';
import { useCarga } from '@/lib/useCarga';

export default function DetalleCita() {
  const { id, nueva } = useLocalSearchParams<{ id: string; nueva?: string }>();
  const t = useTema();
  const router = useRouter();
  const { refrescar } = useSesion();
  const { datos, error, recargar } = useCarga(() => api.get<{ data: Cita }>(`/citas/${id}`));
  const [cancelando, setCancelando] = useState(false);
  const [errorCancelar, setErrorCancelar] = useState<string | null>(null);

  if (!datos && !error) {
    return <Cargando />;
  }

  const cita = datos?.data;

  const cancelar = async () => {
    setCancelando(true);
    setErrorCancelar(null);
    try {
      await api.post(`/citas/${id}/cancelar`, { motivo: 'Cancelada por el cliente desde la app' });
      await recargar();
      void refrescar();
    } catch (e) {
      setErrorCancelar(e instanceof ApiError ? e.message : 'No se pudo cancelar.');
    } finally {
      setCancelando(false);
    }
  };

  const confirmarCancelacion = () => {
    if (Platform.OS === 'web') {
      void cancelar();
      return;
    }
    Alert.alert('Cancelar cita', '¿Seguro que quieres cancelar esta cita?', [
      { text: 'No', style: 'cancel' },
      { text: 'Sí, cancelar', style: 'destructive', onPress: () => void cancelar() },
    ]);
  };

  return (
    <Pantalla>
      <MensajeError mensaje={error} />
      {cita ? (
        <>
          {nueva ? (
            <Tarjeta colorBorde={t.exito}>
              <Texto estilo={{ color: t.exito, fontWeight: '700' }}>¡Cita solicitada!</Texto>
              <Texto suave>Te avisaremos cuando el taller la confirme.</Texto>
            </Tarjeta>
          ) : null}
          <Titulo>{cita.servicio?.nombre ?? 'Cita'}</Titulo>
          <Insignia texto={cita.estado_texto} color={colorEstadoCita(t, cita.estado)} />
          <Tarjeta>
            <Texto>{fechaLarga(cita.inicio)}</Texto>
            <Texto estilo={{ fontSize: 22, fontWeight: '700' }}>{`${hora(cita.inicio)} – ${hora(cita.fin)}`}</Texto>
            {cita.mecanico ? <Texto suave>{`Mecánico: ${cita.mecanico.nombre}`}</Texto> : null}
            {cita.precio > 0 ? <Texto suave>{`Mano de obra: ${dinero(cita.precio)}`}</Texto> : null}
          </Tarjeta>
          {cita.notas_cliente ? (
            <Tarjeta>
              <Texto suave>Lo que reportaste</Texto>
              <Texto>{cita.notas_cliente}</Texto>
            </Tarjeta>
          ) : null}
          {cita.notas_taller ? (
            <Tarjeta>
              <Texto suave>Notas del taller</Texto>
              <Texto>{cita.notas_taller}</Texto>
            </Tarjeta>
          ) : null}
          {cita.puntos_otorgados > 0 ? (
            <Texto estilo={{ color: t.exito, fontWeight: '700' }}>{`Ganaste ${cita.puntos_otorgados} puntos con esta visita.`}</Texto>
          ) : null}
          {cita.motivo_cancelacion ? <Texto suave>{`Motivo de cancelación: ${cita.motivo_cancelacion}`}</Texto> : null}
          <MensajeError mensaje={errorCancelar} />
          {cita.se_puede_cancelar ? (
            <Boton titulo="Cancelar cita" variante="peligro" alPresionar={confirmarCancelacion} cargando={cancelando} />
          ) : null}
          <Boton titulo="Volver" variante="secundario" alPresionar={() => (router.canGoBack() ? router.back() : router.replace('/(tabs)/citas'))} />
        </>
      ) : null}
    </Pantalla>
  );
}
