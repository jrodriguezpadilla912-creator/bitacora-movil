import Ionicons from '@expo/vector-icons/Ionicons';
import { useFocusEffect, useRouter } from 'expo-router';
import { useCallback, type ComponentProps } from 'react';
import { Pressable, View } from 'react-native';

import { Pantalla, Tarjeta, Texto, Vacio } from '@/componentes/ui';
import { useAvisos } from '@/contexto/Avisos';
import { fechaCorta, hora } from '@/lib/fechas';
import { useTema } from '@/lib/tema';
import type { Aviso } from '@/lib/tipos';

const ICONOS: Record<string, ComponentProps<typeof Ionicons>['name']> = {
  cita_confirmada: 'checkmark-circle-outline',
  cita_agendada: 'calendar-outline',
  cita_cancelada: 'close-circle-outline',
  cita_terminada: 'construct-outline',
  recordatorio: 'alarm-outline',
  membresia: 'card-outline',
  membresia_por_vencer: 'time-outline',
  promocion: 'pricetag-outline',
};

/** Bandeja de avisos: todo lo que el taller le ha notificado al cliente. */
export default function Avisos() {
  const { avisos, recargar, marcarTodosLeidos } = useAvisos();
  const router = useRouter();
  const t = useTema();

  // Al abrir la bandeja se actualiza y, al salir, todo queda como leído.
  useFocusEffect(
    useCallback(() => {
      void recargar();
      return () => void marcarTodosLeidos();
    }, [recargar, marcarTodosLeidos]),
  );

  const abrir = (a: Aviso) => {
    if (a.datos.cita_id) {
      router.push({ pathname: '/cita/[id]', params: { id: String(a.datos.cita_id) } });
    }
  };

  return (
    <Pantalla alActualizar={recargar}>
      {avisos.length === 0 ? <Vacio texto="Aquí verás las confirmaciones de tus citas, recordatorios y promociones." /> : null}
      {avisos.map((a) => (
        <Pressable key={a.id} accessibilityRole="button" onPress={() => abrir(a)} disabled={!a.datos.cita_id}>
          <Tarjeta colorBorde={a.leido ? undefined : t.primario}>
            <View style={{ flexDirection: 'row', gap: 12, alignItems: 'flex-start' }}>
              <Ionicons name={ICONOS[a.tipo] ?? 'notifications-outline'} size={22} color={a.tipo === 'promocion' ? t.aviso : t.primario} />
              <View style={{ flex: 1, gap: 4 }}>
                <Texto estilo={{ fontWeight: a.leido ? '500' : '700' }}>{a.titulo}</Texto>
                <Texto suave>{a.mensaje}</Texto>
                <Texto suave estilo={{ fontSize: 12 }}>{`${fechaCorta(a.fecha)} · ${hora(a.fecha)}`}</Texto>
              </View>
            </View>
          </Tarjeta>
        </Pressable>
      ))}
    </Pantalla>
  );
}
