import { useState } from 'react';
import { Pressable, Text, View } from 'react-native';

import { TarjetaCita } from '@/componentes/TarjetaCita';
import { MensajeError, Pantalla, Titulo, Vacio } from '@/componentes/ui';
import { api } from '@/lib/api';
import { useTema } from '@/lib/tema';
import type { Cita, Paginado } from '@/lib/tipos';
import { useCarga } from '@/lib/useCarga';

type Pestana = 'proximas' | 'historial';

export default function MisCitas() {
  const t = useTema();
  const [pestana, setPestana] = useState<Pestana>('proximas');
  const proximas = useCarga(() => api.get<Paginado<Cita>>('/citas?tipo=proximas'));
  const historial = useCarga(() => api.get<Paginado<Cita>>('/citas?tipo=historial'));
  const actual = pestana === 'proximas' ? proximas : historial;

  return (
    <Pantalla alActualizar={actual.recargar} actualizando={actual.actualizando}>
      <Titulo>Mis citas</Titulo>
      <View style={{ flexDirection: 'row', borderWidth: 1, borderColor: t.borde, borderRadius: 10, padding: 3 }}>
        {(['proximas', 'historial'] as const).map((p) => (
          <Pressable
            key={p}
            accessibilityRole="tab"
            accessibilityState={{ selected: pestana === p }}
            onPress={() => setPestana(p)}
            style={{ flex: 1, paddingVertical: 10, borderRadius: 8, alignItems: 'center', backgroundColor: pestana === p ? t.primario : 'transparent' }}
          >
            <Text style={{ fontWeight: '600', color: pestana === p ? t.textoSobrePrimario : t.texto }}>
              {p === 'proximas' ? 'Próximas' : 'Historial y visitas'}
            </Text>
          </Pressable>
        ))}
      </View>
      <MensajeError mensaje={actual.error} />
      {actual.datos?.data.length === 0 ? (
        <Vacio texto={pestana === 'proximas' ? 'No tienes citas próximas.' : 'Aquí aparecerán tus visitas al taller.'} />
      ) : null}
      {actual.datos?.data.map((c) => <TarjetaCita key={c.id} cita={c} />)}
    </Pantalla>
  );
}
