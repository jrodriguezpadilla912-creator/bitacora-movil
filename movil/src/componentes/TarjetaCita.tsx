import { Link } from 'expo-router';
import { Pressable, View } from 'react-native';

import { Insignia, Tarjeta, Texto } from '@/componentes/ui';
import { fechaLarga, hora } from '@/lib/fechas';
import { colorEstadoCita, useTema } from '@/lib/tema';
import type { Cita } from '@/lib/tipos';

export function TarjetaCita({ cita }: { cita: Cita }) {
  const t = useTema();
  const color = colorEstadoCita(t, cita.estado);

  return (
    <Link href={{ pathname: '/cita/[id]', params: { id: String(cita.id) } }} asChild>
      <Pressable accessibilityRole="button" accessibilityLabel={`Cita de ${cita.servicio?.nombre} el ${fechaLarga(cita.inicio)}`}>
        <Tarjeta colorBorde={cita.estado === 'pendiente' ? color : undefined}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', gap: 8 }}>
            <Texto estilo={{ fontWeight: '700', flex: 1 }}>{cita.servicio?.nombre}</Texto>
            <Insignia texto={cita.estado_texto} color={color} />
          </View>
          <Texto>{`${fechaLarga(cita.inicio)} · ${hora(cita.inicio)} a ${hora(cita.fin)}`}</Texto>
          {cita.mecanico ? <Texto suave>{`Mecánico: ${cita.mecanico.nombre}`}</Texto> : null}
          {cita.puntos_otorgados > 0 ? <Texto estilo={{ color: t.exito, fontWeight: '600' }}>{`+${cita.puntos_otorgados} puntos`}</Texto> : null}
        </Tarjeta>
      </Pressable>
    </Link>
  );
}
