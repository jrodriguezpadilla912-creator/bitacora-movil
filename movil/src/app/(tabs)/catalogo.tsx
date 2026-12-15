import { useEffect, useRef, useState } from 'react';
import { ActivityIndicator, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';

import { FotoRefaccion } from '@/componentes/FotoRefaccion';
import { Campo, Insignia, MensajeError, Pantalla, Tarjeta, Texto, Titulo, Vacio } from '@/componentes/ui';
import { api, ApiError } from '@/lib/api';
import { dinero } from '@/lib/fechas';
import { useTema } from '@/lib/tema';
import type { Refaccion } from '@/lib/tipos';

interface RespuestaCatalogo {
  data: Refaccion[];
  categorias: string[];
}

/** Catálogo de refacciones de la tienda: buscar por nombre, marca o número de parte y ver si hay. */
export default function Catalogo() {
  const t = useTema();
  const [buscar, setBuscar] = useState('');
  const [categoria, setCategoria] = useState<string | null>(null);
  const [catalogo, setCatalogo] = useState<RespuestaCatalogo | null>(null);
  const [cargando, setCargando] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const peticionActual = useRef(0);

  // Busca medio segundo después de que el cliente deja de escribir; la última petición gana.
  useEffect(() => {
    const numero = ++peticionActual.current;
    const espera = setTimeout(() => {
      const params = new URLSearchParams();
      if (buscar.trim()) params.set('buscar', buscar.trim());
      if (categoria) params.set('categoria', categoria);

      setCargando(true);
      api.get<RespuestaCatalogo>(`/refacciones?${params.toString()}`)
        .then((r) => {
          if (numero === peticionActual.current) {
            setCatalogo((anterior) => ({ data: r.data, categorias: anterior?.categorias.length ? anterior.categorias : r.categorias }));
            setError(null);
          }
        })
        .catch((e: ApiError) => numero === peticionActual.current && setError(e.message))
        .finally(() => numero === peticionActual.current && setCargando(false));
    }, buscar ? 500 : 0);

    return () => clearTimeout(espera);
  }, [buscar, categoria]);

  return (
    <Pantalla>
      <Titulo>Refacciones</Titulo>
      <Texto suave>Consulta precios y si hay en tienda. Al agendar un servicio te apartamos lo que necesita.</Texto>
      <Campo etiqueta="Buscar" placeholder="Nombre, marca o número de parte" value={buscar} onChangeText={setBuscar} autoCorrect={false} />

      {catalogo?.categorias.length ? (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} style={{ flexGrow: 0 }} contentContainerStyle={{ gap: 8 }}>
          {[null, ...catalogo.categorias].map((c) => {
            const activa = c === categoria;
            return (
              <Pressable
                key={c ?? 'todas'}
                accessibilityRole="button"
                accessibilityState={{ selected: activa }}
                onPress={() => setCategoria(c)}
                style={[estilos.filtro, { borderColor: activa ? t.primario : t.borde, backgroundColor: activa ? t.primario : t.tarjeta }]}
              >
                <Text style={{ color: activa ? t.textoSobrePrimario : t.texto, fontWeight: '600' }}>{c ?? 'Todas'}</Text>
              </Pressable>
            );
          })}
        </ScrollView>
      ) : null}

      <MensajeError mensaje={error} />
      {cargando && !catalogo ? <ActivityIndicator color={t.primario} /> : null}
      {catalogo?.data.length === 0 ? <Vacio texto="No encontramos refacciones con esa búsqueda." /> : null}

      {catalogo?.data.map((r) => (
        <Tarjeta key={r.id}>
          <View style={{ flexDirection: 'row', justifyContent: 'space-between', gap: 12 }}>
            <FotoRefaccion url={r.foto_url} nombre={r.nombre} tamano={72} />
            <View style={{ flex: 1, gap: 2 }}>
              <Texto estilo={{ fontWeight: '700', fontSize: 16 }}>{r.nombre}</Texto>
              {r.marca || r.numero_parte ? <Texto suave>{[r.marca, r.numero_parte].filter(Boolean).join(' · ')}</Texto> : null}
              {r.descripcion ? <Texto suave>{r.descripcion}</Texto> : null}
            </View>
            <Texto estilo={{ fontWeight: '700', fontSize: 16 }}>{dinero(r.precio)}</Texto>
          </View>
          <Insignia texto={r.disponible ? 'Disponible' : 'Sobre pedido'} color={r.disponible ? t.exito : t.aviso} />
        </Tarjeta>
      ))}
    </Pantalla>
  );
}

const estilos = StyleSheet.create({
  filtro: { paddingHorizontal: 16, paddingVertical: 10, borderRadius: 999, borderWidth: 1, minHeight: 44, justifyContent: 'center' },
});
