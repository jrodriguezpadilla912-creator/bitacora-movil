import { useColorScheme } from 'react-native';

import { useSesion } from '@/contexto/Sesion';

/** Colores de la plataforma cuando todavía no se elige refaccionaria. */
const MARCA_BASE = { primario: '#F59E0B', secundario: '#1C1917' };

export interface Tema {
  oscuro: boolean;
  primario: string;
  textoSobrePrimario: string;
  secundario: string;
  fondo: string;
  tarjeta: string;
  borde: string;
  texto: string;
  textoSuave: string;
  exito: string;
  peligro: string;
  aviso: string;
}

/** Elige negro o blanco para que el texto se lea bien sobre el color de la marca. */
function textoLegibleSobre(hex: string): string {
  const limpio = hex.replace('#', '');
  const r = parseInt(limpio.slice(0, 2), 16);
  const g = parseInt(limpio.slice(2, 4), 16);
  const b = parseInt(limpio.slice(4, 6), 16);
  const luminancia = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
  return luminancia > 0.6 ? '#111111' : '#FFFFFF';
}

/** Tema de la app: colores de la refaccionaria + modo claro/oscuro del celular. */
export function useTema(): Tema {
  const { negocio } = useSesion();
  const oscuro = useColorScheme() === 'dark';
  const marca = negocio?.colores ?? MARCA_BASE;

  return {
    oscuro,
    primario: marca.primario,
    textoSobrePrimario: textoLegibleSobre(marca.primario),
    secundario: marca.secundario,
    fondo: oscuro ? '#0C0A09' : '#F5F5F4',
    tarjeta: oscuro ? '#1C1917' : '#FFFFFF',
    borde: oscuro ? '#292524' : '#E7E5E4',
    texto: oscuro ? '#FAFAF9' : '#1C1917',
    textoSuave: oscuro ? '#A8A29E' : '#78716C',
    exito: oscuro ? '#4ADE80' : '#15803D',
    peligro: oscuro ? '#F87171' : '#B91C1C',
    aviso: oscuro ? '#FBBF24' : '#B45309',
  };
}

export const colorEstadoPieza = (tema: Tema, estado: string): string => ({
  apartada: tema.exito,
  por_apartar: tema.aviso,
  sobre_pedido: tema.peligro,
}[estado] ?? tema.textoSuave);

export const colorEstadoCita =(tema: Tema, estado: string): string => ({
  pendiente: tema.aviso,
  confirmada: tema.primario,
  en_servicio: tema.primario,
  terminada: tema.exito,
  cancelada: tema.textoSuave,
  no_asistio: tema.textoSuave,
}[estado] ?? tema.textoSuave);
