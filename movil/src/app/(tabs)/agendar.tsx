import { useRouter } from 'expo-router';
import { useRef, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { FotoRefaccion } from '@/componentes/FotoRefaccion';
import { Boton, Campo, MensajeError, Pantalla, Tarjeta, Texto, Titulo, Vacio } from '@/componentes/ui';
import { api, ApiError } from '@/lib/api';
import { claveDia, dinero, duracion, fechaLarga, partesDia, proximosDias } from '@/lib/fechas';
import { useTema } from '@/lib/tema';
import type { Cita, HorarioLibre, Mecanico, Refaccion, Servicio } from '@/lib/tipos';
import { useCarga } from '@/lib/useCarga';

const DIAS = proximosDias(14);

/** Agendar: servicio (con sus refacciones) → mecánico (opcional) → día → hora → confirmar. */
export default function Agendar() {
  const t = useTema();
  const router = useRouter();
  const { datos: servicios, error: errorServicios, recargar, actualizando } = useCarga(() => api.get<{ data: Servicio[] }>('/servicios'));

  const [servicio, setServicio] = useState<Servicio | null>(null);
  const [mecanico, setMecanico] = useState<Mecanico | null>(null);
  const [dia, setDia] = useState<string>(claveDia(DIAS[0]));
  const [horarios, setHorarios] = useState<HorarioLibre[] | null>(null);
  const [cargandoHoras, setCargandoHoras] = useState(false);
  const [elegido, setElegido] = useState<HorarioLibre | null>(null);
  const [notas, setNotas] = useState('');
  const [traeCliente, setTraeCliente] = useState<number[]>([]);
  const [enviando, setEnviando] = useState(false);
  const [error, setError] = useState<string | null>(null);

  // Se piden los horarios libres cada vez que cambia el servicio, el mecánico o el día.
  // La última petición gana (si el usuario cambia rápido de día, se ignoran las respuestas viejas).
  const peticionActual = useRef(0);

  const elegir = (cambios: { servicio?: Servicio; mecanico?: Mecanico | null; dia?: string }) => {
    const s = cambios.servicio ?? servicio;
    const m = cambios.mecanico !== undefined ? cambios.mecanico : mecanico;
    const d = cambios.dia ?? dia;

    if (cambios.servicio) setServicio(cambios.servicio);
    if (cambios.mecanico !== undefined) setMecanico(cambios.mecanico);
    if (cambios.dia) setDia(cambios.dia);
    if (!s) return;

    const numero = ++peticionActual.current;
    setCargandoHoras(true);
    setElegido(null);
    setError(null);
    const mec = m ? `&mecanico_id=${m.id}` : '';

    api.get<{ horarios: HorarioLibre[] }>(`/disponibilidad?servicio_id=${s.id}&fecha=${d}${mec}`)
      .then((r) => numero === peticionActual.current && setHorarios(r.horarios))
      .catch((e: ApiError) => {
        if (numero === peticionActual.current) {
          setHorarios([]);
          setError(e.message);
        }
      })
      .finally(() => numero === peticionActual.current && setCargandoHoras(false));
  };

  const reiniciar = () => {
    setServicio(null);
    setMecanico(null);
    setHorarios(null);
    setElegido(null);
    setNotas('');
    setTraeCliente([]);
    setError(null);
  };

  const alternarLaTraigo = (id: number) =>
    setTraeCliente((actual) => (actual.includes(id) ? actual.filter((x) => x !== id) : [...actual, id]));

  // Lo que se cobraría en refacciones: todas menos las que el cliente dice que trae.
  const totalPiezas = (servicio?.refacciones ?? [])
    .filter((r) => !traeCliente.includes(r.id))
    .reduce((suma, r) => suma + (r.subtotal ?? 0), 0);
  const totalEstimado = (servicio?.precio ?? 0) + totalPiezas;

  const confirmar = async () => {
    if (!servicio || !elegido) {
      return;
    }
    setEnviando(true);
    setError(null);
    try {
      const r = await api.post<{ data: Cita; message: string }>('/citas', {
        servicio_id: servicio.id,
        mecanico_id: mecanico?.id ?? null,
        inicio: elegido.inicio,
        notas: notas.trim() || null,
        trae_cliente: traeCliente,
      });
      reiniciar();
      router.push({ pathname: '/cita/[id]', params: { id: String(r.data.id), nueva: '1' } });
    } catch (e) {
      setError(e instanceof ApiError ? e.message : 'No se pudo agendar.');
    } finally {
      setEnviando(false);
    }
  };

  // Paso 1: elegir servicio.
  if (!servicio) {
    return (
      <Pantalla alActualizar={recargar} actualizando={actualizando}>
        <Titulo>Agendar servicio</Titulo>
        <Texto suave>¿Qué necesita tu unidad?</Texto>
        <MensajeError mensaje={errorServicios} />
        {servicios?.data.length === 0 ? <Vacio texto="Por ahora no hay servicios disponibles para agendar." /> : null}
        {servicios?.data.map((s) => (
          <Pressable key={s.id} accessibilityRole="button" onPress={() => elegir({ servicio: s })}>
            <Tarjeta>
              <Texto estilo={{ fontWeight: '700', fontSize: 16 }}>{s.nombre}</Texto>
              {s.descripcion ? <Texto suave>{s.descripcion}</Texto> : null}
              <Texto>{`${duracion(s.duracion_minutos)} · ${s.precio > 0 ? `${dinero(s.precio)} mano de obra` : 'Se cotiza en el taller'}`}</Texto>
              {s.refacciones?.length ? (
                <Texto suave>{`Incluye ${s.refacciones.length} ${s.refacciones.length === 1 ? 'refacción' : 'refacciones'} · ${dinero(s.total_refacciones ?? 0)}`}</Texto>
              ) : null}
            </Tarjeta>
          </Pressable>
        ))}
      </Pantalla>
    );
  }

  // Pasos 2-4: mecánico, día y hora.
  return (
    <Pantalla>
      <Pressable accessibilityRole="button" onPress={reiniciar}>
        <Texto estilo={{ color: t.primario, fontWeight: '600' }}>← Cambiar servicio</Texto>
      </Pressable>
      <Titulo>{servicio.nombre}</Titulo>
      <Texto suave>{duracion(servicio.duracion_minutos)}</Texto>

      {servicio.refacciones?.length ? (
        <>
          <Titulo chico>Refacciones que lleva</Titulo>
          <Texto suave>La tienda las tendrá listas para tu cita. Si ya traes alguna, márcala.</Texto>
          {servicio.refacciones.map((r) => (
            <PiezaDelServicio key={r.id} refaccion={r} laTraigo={traeCliente.includes(r.id)} alAlternar={() => alternarLaTraigo(r.id)} />
          ))}
        </>
      ) : null}

      <Titulo chico>Mecánico</Titulo>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ flexGrow: 0 }} contentContainerStyle={{ gap: 8, alignItems: 'center' }}>
        <Opcion texto="El que esté disponible" activa={!mecanico} alPresionar={() => elegir({ mecanico: null })} />
        {servicio.mecanicos?.map((m) => (
          <Opcion key={m.id} texto={m.nombre} activa={mecanico?.id === m.id} alPresionar={() => elegir({ mecanico: m })} />
        ))}
      </ScrollView>

      <Titulo chico>Día</Titulo>
      <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ flexGrow: 0 }} contentContainerStyle={{ gap: 8, alignItems: 'center' }}>
        {DIAS.map((d) => {
          const clave = claveDia(d);
          const p = partesDia(d);
          const activa = clave === dia;
          return (
            <Pressable
              key={clave}
              accessibilityRole="button"
              accessibilityState={{ selected: activa }}
              onPress={() => elegir({ dia: clave })}
              style={[estilos.dia, { borderColor: activa ? t.primario : t.borde, backgroundColor: activa ? t.primario : t.tarjeta }]}
            >
              <Text style={{ color: activa ? t.textoSobrePrimario : t.textoSuave, fontSize: 12 }}>{p.semana}</Text>
              <Text style={{ color: activa ? t.textoSobrePrimario : t.texto, fontSize: 20, fontWeight: '700' }}>{p.dia}</Text>
              <Text style={{ color: activa ? t.textoSobrePrimario : t.textoSuave, fontSize: 12 }}>{p.mes}</Text>
            </Pressable>
          );
        })}
      </ScrollView>

      <Titulo chico>Hora</Titulo>
      {cargandoHoras ? <ActivityIndicator color={t.primario} /> : null}
      {!cargandoHoras && horarios?.length === 0 ? <Vacio texto="No hay horarios libres ese día. Prueba otro día u otro mecánico." /> : null}
      {!cargandoHoras ? (
        <View style={{ flexDirection: 'row', flexWrap: 'wrap', gap: 8 }}>
          {horarios?.map((h) => (
            <Opcion key={h.inicio} texto={h.hora} activa={elegido?.inicio === h.inicio} alPresionar={() => setElegido(h)} />
          ))}
        </View>
      ) : null}

      {elegido ? (
        <>
          <Campo
            etiqueta="¿Qué le pasa a tu unidad? (opcional)"
            placeholder="Ej. Rechinan los frenos al bajar pendientes"
            multiline
            value={notas}
            onChangeText={setNotas}
          />
          <Tarjeta colorBorde={t.primario}>
            <Texto estilo={{ fontWeight: '700' }}>{servicio.nombre}</Texto>
            <Texto>{`${fechaLarga(elegido.inicio)} · ${elegido.hora} a ${elegido.fin}`}</Texto>
            <Texto suave>{mecanico ? `Con ${mecanico.nombre}` : 'Te asignamos al mecánico disponible'}</Texto>
            {servicio.refacciones?.length ? (
              <>
                <Texto suave>{`Mano de obra ${dinero(servicio.precio)} + refacciones ${dinero(totalPiezas)}`}</Texto>
                <Texto estilo={{ fontWeight: '700' }}>{`Total estimado: ${dinero(totalEstimado)}`}</Texto>
              </>
            ) : null}
            <Texto suave>El taller confirmará tu cita.</Texto>
          </Tarjeta>
        </>
      ) : null}

      <MensajeError mensaje={error} />
      <Boton titulo="Solicitar cita" alPresionar={confirmar} cargando={enviando} deshabilitado={!elegido} />
    </Pantalla>
  );
}

/** Una refacción del kit: cantidad, importe, si hay en tienda y el botón "Yo la traigo". */
function PiezaDelServicio({ refaccion, laTraigo, alAlternar }: { refaccion: Refaccion; laTraigo: boolean; alAlternar: () => void }) {
  const t = useTema();
  return (
    <Tarjeta>
      <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 12 }}>
        <FotoRefaccion url={refaccion.foto_url} nombre={refaccion.nombre} tamano={56} />
        <View style={{ flex: 1, gap: 2 }}>
          <Texto estilo={{ fontWeight: '700', textDecorationLine: laTraigo ? 'line-through' : 'none' }}>
            {`${refaccion.cantidad} × ${refaccion.nombre}`}
          </Texto>
          {refaccion.marca || refaccion.numero_parte ? (
            <Texto suave>{[refaccion.marca, refaccion.numero_parte].filter(Boolean).join(' · ')}</Texto>
          ) : null}
          <Texto estilo={{ color: laTraigo ? t.textoSuave : refaccion.alcanza ? t.exito : t.aviso, fontSize: 13 }}>
            {laTraigo ? 'La traes tú' : refaccion.alcanza ? 'Disponible en tienda' : 'Sobre pedido'}
          </Texto>
        </View>
        <Texto estilo={{ fontWeight: '700', color: laTraigo ? t.textoSuave : t.texto }}>{dinero(refaccion.subtotal ?? 0)}</Texto>
      </View>
      <View style={{ alignSelf: 'flex-start' }}>
        <Opcion texto={laTraigo ? '✓ Yo la traigo' : 'Yo la traigo'} activa={laTraigo} alPresionar={alAlternar} />
      </View>
    </Tarjeta>
  );
}

function Opcion({ texto, activa, alPresionar }: { texto: string; activa: boolean; alPresionar: () => void }) {
  const t = useTema();
  return (
    <Pressable
      accessibilityRole="button"
      accessibilityState={{ selected: activa }}
      onPress={alPresionar}
      style={[estilos.opcion, { borderColor: activa ? t.primario : t.borde, backgroundColor: activa ? t.primario : t.tarjeta }]}
    >
      <Text style={{ color: activa ? t.textoSobrePrimario : t.texto, fontWeight: '600' }}>{texto}</Text>
    </Pressable>
  );
}

const estilos = StyleSheet.create({
  dia: { width: 64, paddingVertical: 10, borderRadius: 12, borderWidth: 1, alignItems: 'center' },
  opcion: { paddingHorizontal: 16, paddingVertical: 10, borderRadius: 999, borderWidth: 1, minHeight: 44, justifyContent: 'center' },
});
