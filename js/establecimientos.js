document.addEventListener('DOMContentLoaded', () => {
    cargarEstablecimientosFooter();
});

async function cargarEstablecimientosFooter() {
    const contenedor = document.getElementById('footer-sedes-list');
    if (!contenedor) return;

    try {
        // 1. Pedir datos al servidor
        const response = await fetch('/models/listar_establecimientos.php');
        const sedes = await response.json();

        // 2. Si no hay sedes, mostrar mensaje
        if (sedes.length === 0) {
            contenedor.innerHTML = '<p class="footer-text">No hay tiendas registradas.</p>';
            return;
        }

        // 3. Generar HTML
        let html = '';
        sedes.forEach(sede => {
            // Limpiar el teléfono para el enlace de WhatsApp (solo números)
            const telefonoLimpio = sede.telefono ? sede.telefono.replace(/\D/g, '') : '';
            
            // Determinar si mostramos el botón de WhatsApp
            let botonWhatsapp = '';
            if (telefonoLimpio) {
                // Asumimos código país 51 (Perú) si no viene incluido
                const numeroFinal = telefonoLimpio.startsWith('51') ? telefonoLimpio : '51' + telefonoLimpio;
                
                botonWhatsapp = `
                    <a href="https://wa.me/${numeroFinal}?text=Hola,%20tengo%20una%20consulta." 
                       target="_blank" 
                       class="btn-whatsapp-footer">
                        <i class="fab fa-whatsapp"></i> Consultar: ${sede.telefono}
                    </a>
                `;
            }

            html += `
                <div class="sede-item ${sede.es_principal == 1 ? 'sede-principal' : ''}">
                    <h5 class="sede-nombre">${sede.nombre}</h5>
                    <p class="sede-direccion">
                        <i class="fas fa-map-marker-alt"></i> ${sede.direccion}
                    </p>
                    ${botonWhatsapp}
                </div>
            `;
        });

        // 4. Insertar en el footer
        contenedor.innerHTML = html;

    } catch (error) {
        console.error('Error cargando establecimientos:', error);
        contenedor.innerHTML = '<p class="footer-text">Error al cargar tiendas.</p>';
    }
}