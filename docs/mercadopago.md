# Integración Mercado Pago

Checkout Pro (preferencia + redirect) para **pedidos delivery** y **recarga de monedero**, en paralelo a Culqi / Yape / Plin.

## Configuración

1. Edita [`core/mercadopago_config.php`](../core/mercadopago_config.php):
   - `MP_ACCESS_TOKEN` — token de prueba (`TEST-…`) o producción (`APP_USR-…`)
   - `MP_PUBLIC_KEY` — opcional (Checkout Pro no lo exige)
   - `MP_MODE` — `test` o `live` (elige `init_point` vs `sandbox_init_point`)
   - `MP_CURRENCY` — `PEN`

2. En el panel de desarrolladores de Mercado Pago, configura el webhook:
   - URL: `https://TU-DOMINIO/models/mercadopago_webhook.php`
   - Eventos: pagos (`payment`)

3. En **localhost HTTP** los webhooks de MP no llegan solos: usa el retorno del comprador (`mercadopago_retorno.php`) o un túnel HTTPS (ngrok) apuntando al webhook.

## Flujo pedido

1. Usuario en `pedido_pago.php` → pestaña Mercado Pago → `models/pedido_pago_mercadopago.php`
2. Se crea (si hace falta) el pedido, se genera preferencia y se redirige a `init_point`
3. Tras pagar: `models/mercadopago_retorno.php` consulta el pago y marca el pedido
4. En paralelo el webhook puede confirmar el mismo cobro (idempotente)

## Flujo monedero

1. Cuenta → Mi monedero → pestaña Mercado Pago → `models/credito_recarga_mercadopago.php`
2. Retorno / webhook aprueban la recarga vía `credito_aprobar_recarga`

## Archivos clave

| Archivo | Rol |
|---------|-----|
| `core/mercadopago_config.php` | Tokens |
| `includes/mercadopago_helper.php` | API (preferencia, pago) |
| `includes/mercadopago_pago_helper.php` | Aplicar pago a pedido/recarga |
| `models/pedido_pago_mercadopago.php` | Crear preferencia pedido |
| `models/credito_recarga_mercadopago.php` | Crear preferencia recarga |
| `models/mercadopago_webhook.php` | IPN |
| `models/mercadopago_retorno.php` | back_urls |
| `core/migrations/apply_mercadopago_integracion.php` | Columnas BD |

## Migración

```bash
C:\xampp\php\php.exe core\migrations\apply_mercadopago_integracion.php
```

Añade `mercadopago` a `pago_metodo` y columnas `mp_preference_id` / `mp_payment_id` en `pedido` y `credito_recarga`.
