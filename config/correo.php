<?php
/**
 * ============================================================================
 *  CONFIGURACIÓN DEL CORREO — GMAIL (usado por enviar_correo.php)
 * ============================================================================
 *  Solo faltan 2 datos: tu correo de Gmail y la contraseña de aplicación.
 *
 *  CÓMO OBTENER LA CONTRASEÑA DE APLICACIÓN (16 caracteres):
 *   1. Activa la verificación en 2 pasos:
 *      https://myaccount.google.com/security
 *   2. Entra a https://myaccount.google.com/apppasswords
 *   3. Crea una app llamada "Nodo Store" y copia los 16 caracteres.
 *   4. Pega ese valor en SMTP_KEY y SMTP_PASSWORD (sin espacios).
 *
 *  No uses tu contraseña normal de Gmail: Google la rechaza.
 * ============================================================================
 */

/* 1. PUERTO: 587 = STARTTLS (recomendado para Gmail) | 465 = SSL ------------ */
const SMTP_PORT = 587;

/* 2. SERVIDOR SMTP DE GMAIL ------------------------------------------------ */
const SMTP_HOST = 'smtp.gmail.com';

/* 3. CUENTA DE ENVÍO -------------------------------------------------------
 *  Debe ser el MISMO correo con el que creaste la contraseña de aplicación.
 */
const SMTP_USER = 'REEMPLAZAR_CON_TU_CORREO@gmail.com';
const SMTP_FROM_EMAIL = 'REEMPLAZAR_CON_TU_CORREO@gmail.com';
const SMTP_FROM_NAME = 'Nodo Store';

/* 4. KEY / CONTRASEÑA DE APLICACIÓN (16 caracteres, sin espacios) ---------- */
const SMTP_KEY = 'REEMPLAZAR_CON_PASSWORD_DE_APLICACION';
const SMTP_PASSWORD = 'REEMPLAZAR_CON_PASSWORD_DE_APLICACION';

/* 5. CIFRADO: 'tls' para 587, 'ssl' para 465 ------------------------------- */
const SMTP_ENCRYPTION = 'tls';

/* 6. CORREO QUE RECIBE LOS MENSAJES ----------------------------------------
 *  Puede ser el mismo Gmail u otro correo tuyo.
 */
const CORREO_DESTINO = 'REEMPLAZAR_CON_TU_CORREO@gmail.com';
const NOMBRE_DESTINO = 'Nodo Store';

/**
 * Comprueba que no queden valores de ejemplo antes de intentar enviar.
 */
function configuracionCorreoLista(): bool
{
    $valores = [
        SMTP_HOST,
        SMTP_USER,
        SMTP_FROM_EMAIL,
        SMTP_KEY,
        SMTP_PASSWORD,
        CORREO_DESTINO,
    ];

    foreach ($valores as $valor) {
        if (stripos($valor, 'REEMPLAZAR') !== false || stripos($valor, 'tudominio.com') !== false) {
            return false;
        }
    }

    return true;
}
