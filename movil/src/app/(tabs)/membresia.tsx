import { View } from 'react-native';

import { Insignia, MensajeError, Pantalla, Tarjeta, Texto, Titulo, Vacio } from '@/componentes/ui';
import { api } from '@/lib/api';
import { dinero, fechaCorta } from '@/lib/fechas';
import { useTema } from '@/lib/tema';
import type { Membresia, MovimientoPuntos, PlanMembresia } from '@/lib/tipos';
import { useCarga } from '@/lib/useCarga';

interface RespuestaMembresia {
  actual: Membresia | null;
  historial: { data: Membresia[] } | Membresia[];
  planes_disponibles: PlanMembresia[] | { data: PlanMembresia[] };
  como_contratar: string;
}

interface RespuestaPuntos {
  saldo: number;
  puntos_por_visita: number;
  movimientos: { data: MovimientoPuntos[] };
}

/** Las colecciones de Laravel pueden venir como arreglo o como { data: [...] }. */
const lista = <T,>(valor: T[] | { data: T[] } | undefined): T[] => (Array.isArray(valor) ? valor : valor?.data ?? []);

export default function MembresiaYPuntos() {
  const t = useTema();
  const membresia = useCarga(() => api.get<RespuestaMembresia>('/membresia'));
  const puntos = useCarga(() => api.get<RespuestaPuntos>('/puntos'));
  const actual = membresia.datos?.actual;

  return (
    <Pantalla
      alActualizar={() => { void membresia.recargar(); void puntos.recargar(); }}
      actualizando={membresia.actualizando || puntos.actualizando}
    >
      <Titulo>Membresía y puntos</Titulo>
      <MensajeError mensaje={membresia.error ?? puntos.error} />

      {actual ? (
        <Tarjeta estilo={{ backgroundColor: actual.plan.color ?? t.secundario, borderColor: actual.plan.color ?? t.secundario }}>
          <Texto estilo={{ color: '#FFFFFF', opacity: 0.85 }}>Tu membresía</Texto>
          <Texto estilo={{ color: '#FFFFFF', fontSize: 26, fontWeight: '800' }}>{actual.plan.nombre}</Texto>
          <Texto estilo={{ color: '#FFFFFF' }}>{`Vigente hasta el ${fechaCorta(actual.fecha_fin)} (${actual.dias_restantes} días)`}</Texto>
          <Beneficios plan={actual.plan} claro />
        </Tarjeta>
      ) : membresia.datos ? (
        <Tarjeta>
          <Texto estilo={{ fontWeight: '700' }}>Aún no tienes membresía</Texto>
          <Texto suave>{membresia.datos.como_contratar}</Texto>
        </Tarjeta>
      ) : null}

      {puntos.datos ? (
        <Tarjeta>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-end' }}>
            <View>
              <Texto suave>Tus puntos</Texto>
              <Texto estilo={{ fontSize: 32, fontWeight: '800', color: t.primario }}>{String(puntos.datos.saldo)}</Texto>
            </View>
            <Texto suave>{`+${puntos.datos.puntos_por_visita} por visita`}</Texto>
          </View>
          <Texto suave>Canjéalos en el mostrador por descuentos y beneficios.</Texto>
        </Tarjeta>
      ) : null}

      <Titulo chico>Bitácora de puntos</Titulo>
      {puntos.datos && lista(puntos.datos.movimientos).length === 0 ? <Vacio texto="Todavía no tienes movimientos de puntos." /> : null}
      {lista(puntos.datos?.movimientos).map((m) => (
        <View key={m.id} style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 12, paddingVertical: 6, borderBottomWidth: 1, borderColor: t.borde }}>
          <View style={{ flex: 1 }}>
            <Texto>{m.concepto}</Texto>
            <Texto suave>{fechaCorta(m.fecha)}</Texto>
          </View>
          <Texto estilo={{ fontWeight: '700', color: m.puntos >= 0 ? t.exito : t.peligro }}>{m.puntos > 0 ? `+${m.puntos}` : String(m.puntos)}</Texto>
        </View>
      ))}

      <Titulo chico>Planes de la refaccionaria</Titulo>
      {lista(membresia.datos?.planes_disponibles).map((p) => (
        <Tarjeta key={p.id} colorBorde={p.color ?? undefined}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center' }}>
            <Texto estilo={{ fontWeight: '700', fontSize: 17 }}>{p.nombre}</Texto>
            {actual?.plan.id === p.id ? <Insignia texto="Tu plan" color={t.exito} /> : null}
          </View>
          <Texto>{`${dinero(p.precio)} / ${p.duracion}`}</Texto>
          {p.descripcion ? <Texto suave>{p.descripcion}</Texto> : null}
          <Beneficios plan={p} />
        </Tarjeta>
      ))}
    </Pantalla>
  );
}

function Beneficios({ plan, claro = false }: { plan: PlanMembresia; claro?: boolean }) {
  const estilo = claro ? { color: '#FFFFFF' } : undefined;
  const items = [
    plan.descuento_refacciones > 0 ? `${plan.descuento_refacciones}% de descuento en refacciones` : null,
    plan.descuento_servicios > 0 ? `${plan.descuento_servicios}% de descuento en mano de obra` : null,
    plan.multiplicador_puntos > 1 ? `Puntos x${plan.multiplicador_puntos} en cada visita` : null,
    ...plan.beneficios,
  ].filter((b): b is string => Boolean(b));

  return (
    <View style={{ gap: 4 }}>
      {items.map((b) => <Texto key={b} estilo={estilo}>{`✓ ${b}`}</Texto>)}
    </View>
  );
}
