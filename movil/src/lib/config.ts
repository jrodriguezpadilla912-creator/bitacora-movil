/**
 * Dirección del servidor de Bitácora Móvil.
 * En el celular NO sirve "localhost": usa la IP de tu computadora en la red Wi-Fi,
 * por ejemplo http://192.168.1.50:8000 (se configura en el archivo .env de esta carpeta).
 */
export const API_URL = (process.env.EXPO_PUBLIC_API_URL ?? 'http://localhost:8000').replace(/\/$/, '');
