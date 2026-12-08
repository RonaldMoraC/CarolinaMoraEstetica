<?php
/**
 * Módulo de Facturación, Caja POS (Venta Directa) e IVA Configurable
 * Estética Carolina Mora - CarolinaMoraEstetica
 */

$pageTitle = 'Facturación y Caja POS';
$pageSubtitle = 'Ingresos por citas, venta directa de productos estéticos (gafas, fajas, skincare), recibos e IVA configurable.';
$activeModule = 'facturacion';

ob_start();
?>

<style>
.pos-tabs {
    display: inline-flex;
    background: #F1F5F9;
    padding: 4px;
    border-radius: 10px;
    gap: 4px;
    margin-bottom: 16px;
}
.pos-tab {
    border: none;
    background: transparent;
    padding: 9px 16px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.88rem;
    color: #475569;
    cursor: pointer;
}
.pos-tab--active {
    background: #FFFFFF;
    color: #0F172A;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
}
.pos-panel { display: none; }
.pos-panel--active { display: block; }
.pos-card {
    background: #FFFFFF;
    border: 1px solid var(--color-border-light);
    border-radius: 14px;
    padding: 18px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.pos-kpi-row {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.pos-kpi {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 14px 16px;
    border: 1px solid var(--color-border-light);
    border-left: 4px solid var(--c, #0EA5E9);
}
.pos-kpi small { font-size: 0.72rem; font-weight: 700; color: #64748B; text-transform: uppercase; }
.pos-kpi strong { display: block; font-size: 1.5rem; margin-top: 4px; color: #0F172A; }
.pos-grid {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 16px;
}
@media (max-width: 960px) { .pos-grid { grid-template-columns: 1fr; } }
</style>

<div class="pos-kpi-row">
    <div class="pos-kpi" style="--c:#16A34A;"><small>Ingresos de Hoy (Pagados)</small><strong id="kpiTodayIncome">$0</strong></div>
    <div class="pos-kpi" style="--c:#0EA5E9;"><small>Total Facturado Pagado (Filtro)</small><strong id="kpiPaidTotal">$0</strong></div>
    <div class="pos-kpi" style="--c:#F59E0B;"><small>Cuentas por Cobrar (Pendientes)</small><strong id="kpiUnpaidTotal">$0</strong></div>
</div>

<div class="pos-tabs">
    <button type="button" class="pos-tab pos-tab--active" data-pos-tab="panel-invoices">Facturas e Ingresos</button>
    <button type="button" class="pos-tab" data-pos-tab="panel-direct-pos">Venta Directa de Productos (POS)</button>
    <button type="button" class="pos-tab" data-pos-tab="panel-tax">Configuración IVA y Recibos</button>
</div>

<!-- PANEL 1: FACTURAS E INGRESOS -->
<section id="panel-invoices" class="pos-panel pos-panel--active pos-card">
    <div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-bottom:14px;">
        <div>
            <label style="font-size:0.75rem;font-weight:700;">Desde</label>
            <input type="date" id="invDateFrom" class="form-input">
        </div>
        <div>
            <label style="font-size:0.75rem;font-weight:700;">Hasta</label>
            <input type="date" id="invDateTo" class="form-input">
        </div>
        <div>
            <label style="font-size:0.75rem;font-weight:700;">Estado</label>
            <select id="invStatus" class="form-input">
                <option value="ALL">Todos</option>
                <option value="PAID">Pagadas</option>
                <option value="UNPAID">Pendientes de Cobro</option>
            </select>
        </div>
        <div style="flex:1;min-width:190px;">
            <label style="font-size:0.75rem;font-weight:700;">Buscar</label>
            <input type="text" id="invSearch" class="form-input" placeholder="Número de factura o cliente..." style="width:100%;">
        </div>
        <button type="button" class="btn btn--primary btn--sm" id="btnFilterInvoices">Filtrar</button>
    </div>

    <div style="overflow-x:auto;">
        <table class="table" style="width:100%;">
            <thead>
                <tr>
                    <th>Factura</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Origen</th>
                    <th>Método</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody id="invoicesTableBody">
                <tr><td colspan="8" style="text-align:center;padding:24px;color:#64748B;">Cargando facturas...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- PANEL 2: VENTA DIRECTA DE PRODUCTOS (POS MOSTRADOR) -->
<section id="panel-direct-pos" class="pos-panel">
    <div class="pos-grid">
        <div class="pos-card">
            <h3 style="margin:0 0 10px 0;">Catálogo de Productos en Tienda</h3>
            <input type="text" id="posProductSearch" class="form-input" placeholder="Buscar gafas, fajas, sueros, cremas..." style="width:100%;margin-bottom:10px;">
            <div id="posProductList" style="max-height:420px;overflow-y:auto;"></div>
        </div>

        <div class="pos-card">
            <h3 style="margin:0 0 10px 0;">Carrito de Venta Directa</h3>
            <div style="margin-bottom:10px;">
                <label style="font-size:0.78rem;font-weight:700;">Cliente (opcional — por defecto Cliente Mostrador)</label>
                <select id="posClientSelect" class="form-input" style="width:100%;">
                    <option value="">Cliente Mostrador (Sin registro)</option>
                </select>
            </div>

            <div id="posCartItems" style="margin-bottom:12px;">
                <div style="color:#64748B;font-size:0.85rem;">Agrega productos desde el catálogo de la izquierda.</div>
            </div>

            <div style="border-top:1px solid #E2E8F0;padding-top:10px;margin-bottom:12px;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    <div>
                        <label style="font-size:0.76rem;font-weight:700;">Método de Pago</label>
                        <select id="posPayMethod" class="form-input" style="width:100%;">
                            <option value="CASH">Efectivo</option>
                            <option value="TRANSFER">Transferencia</option>
                            <option value="NEQUI">Nequi</option>
                            <option value="DAVIPLATA">Daviplata</option>
                            <option value="DEBIT_CARD">Tarjeta Débito</option>
                            <option value="CREDIT_CARD">Tarjeta Crédito</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size:0.76rem;font-weight:700;">Descuento ($ COP)</label>
                        <input type="number" id="posDiscount" class="form-input" value="0" min="0" step="1000" style="width:100%;">
                    </div>
                </div>
                <div id="posTotalsSummary" style="text-align:right;font-size:0.9rem;line-height:1.5;"></div>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap;">
                <button type="button" class="btn btn--secondary btn--sm" id="btnPosDefer">Guardar Pendiente</button>
                <button type="button" class="btn btn--primary" id="btnPosCheckout">Cobrar y Emitir Recibo</button>
            </div>
        </div>
    </div>
</section>

<!-- PANEL 3: CONFIGURACIÓN IVA Y RECIBOS -->
<section id="panel-tax" class="pos-panel pos-card" style="max-width:680px;">
    <h3 style="margin:0 0 12px 0;">Configuración Tributaria (IVA) y Encabezado de Recibos</h3>
    <form id="formTaxSettings">
        <div style="margin-bottom:12px;">
            <label style="display:flex;align-items:center;gap:8px;font-weight:700;cursor:pointer;">
                <input type="checkbox" id="cfgAppliesTax">
                Aplicar IVA en la facturación de esta sede
            </label>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
            <div>
                <label style="font-size:0.8rem;font-weight:700;">Porcentaje de IVA (%)</label>
                <input type="number" id="cfgTaxRate" class="form-input" step="0.01" min="0" max="100" value="19" style="width:100%;">
            </div>
            <div>
                <label style="font-size:0.8rem;font-weight:700;">Modo de cálculo del IVA</label>
                <select id="cfgTaxIncluded" class="form-input" style="width:100%;">
                    <option value="1">El precio de venta YA INCLUYE IVA</option>
                    <option value="0">Sumar IVA adicional al subtotal</option>
                </select>
            </div>
        </div>

        <div style="margin-bottom:12px;">
            <label style="font-size:0.8rem;font-weight:700;">NIT / RUT / Identificación Fiscal</label>
            <input type="text" id="cfgTaxId" class="form-input" placeholder="Ej: 900.123.456-7 · Régimen Simple" style="width:100%;">
        </div>

        <div style="margin-bottom:14px;">
            <label style="font-size:0.8rem;font-weight:700;">Pie de página del recibo</label>
            <textarea id="cfgReceiptFooter" class="form-input" rows="2" style="width:100%;" placeholder="¡Gracias por confiar en Estética Carolina Mora!"></textarea>
        </div>

        <button type="submit" class="btn btn--primary">Guardar Configuración</button>
    </form>
</section>

<script>
(function() {
    let products = [];
    let cart = [];
    let taxCfg = { applies_tax: false, default_tax_rate: 19, tax_included_in_price: true };

    function api() { return AdminApp.getApi(); }
    function alerts() { return AdminApp.getAlerts(); }
    function modal() { return AdminApp.getModal(); }

    async function init() {
        document.querySelectorAll('[data-pos-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-pos-tab]').forEach(b => b.classList.remove('pos-tab--active'));
                document.querySelectorAll('.pos-panel').forEach(p => p.classList.remove('pos-panel--active'));
                btn.classList.add('pos-tab--active');
                document.getElementById(btn.dataset.posTab).classList.add('pos-panel--active');
            });
        });

        await Promise.all([loadInvoices(), loadProducts(), loadClients(), loadTaxSettings()]);

        document.getElementById('btnFilterInvoices').addEventListener('click', loadInvoices);
        document.getElementById('posProductSearch').addEventListener('input', renderProductCatalog);
        document.getElementById('posDiscount').addEventListener('input', renderCart);
        document.getElementById('btnPosCheckout').addEventListener('click', () => submitDirectSale(false));
        document.getElementById('btnPosDefer').addEventListener('click', () => submitDirectSale(true));

        document.getElementById('formTaxSettings').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const res = await api().put('/api/v1/billing/tax-settings', {
                    branch_id: 1,
                    applies_tax: document.getElementById('cfgAppliesTax').checked,
                    default_tax_rate: parseFloat(document.getElementById('cfgTaxRate').value || '0'),
                    tax_included_in_price: document.getElementById('cfgTaxIncluded').value === '1',
                    tax_id: document.getElementById('cfgTaxId').value.trim(),
                    receipt_footer: document.getElementById('cfgReceiptFooter').value.trim()
                });
                taxCfg = res.data;
                renderCart();
                alerts().success('Configuración de IVA guardada en la base de datos.');
            } catch (err) { alerts().error(err.message || 'No se pudo guardar la configuración.'); }
        });
    }

    async function loadInvoices() {
        const params = new URLSearchParams();
        const df = document.getElementById('invDateFrom').value;
        const dt = document.getElementById('invDateTo').value;
        const st = document.getElementById('invStatus').value;
        const q = document.getElementById('invSearch').value.trim();
        if (df) params.set('date_from', df);
        if (dt) params.set('date_to', dt);
        if (st && st !== 'ALL') params.set('status', st);
        if (q) params.set('search', q);

        try {
            const res = await api().get('/api/v1/billing/invoices?' + params.toString());
            const list = res.data?.invoices || [];
            const sum = res.data?.summary || {};

            document.getElementById('kpiTodayIncome').textContent = formatCOP(sum.today_income || 0);
            document.getElementById('kpiPaidTotal').textContent = formatCOP(sum.total_paid || 0);
            document.getElementById('kpiUnpaidTotal').textContent = formatCOP(sum.total_unpaid || 0);

            const tbody = document.getElementById('invoicesTableBody');
            if (!list.length) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:24px;color:#64748B;">No hay facturas registradas.</td></tr>';
                return;
            }
            tbody.innerHTML = list.map(inv => `
                <tr>
                    <td><strong>${escapeHtml(inv.invoice_number)}</strong></td>
                    <td>${escapeHtml(inv.issued_at || '')}</td>
                    <td>${escapeHtml(inv.client_name || 'Cliente Mostrador')}</td>
                    <td>${inv.appointment_id ? `Cita #${inv.appointment_id}` : 'Venta POS'}</td>
                    <td>${escapeHtml(inv.payment_method || '-')}</td>
                    <td><strong>${formatCOP(inv.grand_total)}</strong></td>
                    <td><span class="badge ${inv.billing_status === 'PAID' ? 'badge--success' : 'badge--warning'}">${escapeHtml(inv.billing_status)}</span></td>
                    <td>
                        <div style="display:flex;gap:6px;">
                            <button type="button" class="btn btn--secondary btn--sm btn-inv-receipt" data-id="${inv.invoice_id}">🧾 Recibo</button>
                            ${inv.billing_status !== 'PAID' ? `<button type="button" class="btn btn--primary btn--sm btn-inv-pay" data-id="${inv.invoice_id}">💳 Cobrar</button>` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');

            tbody.querySelectorAll('.btn-inv-receipt').forEach(b => b.addEventListener('click', () => openReceipt(parseInt(b.dataset.id, 10))));
            tbody.querySelectorAll('.btn-inv-pay').forEach(b => b.addEventListener('click', () => payInvoice(parseInt(b.dataset.id, 10))));
        } catch (err) { alerts().error(err.message || 'Error cargando facturas.'); }
    }

    async function payInvoice(invoiceId) {
        const method = prompt('Método de pago (CASH, TRANSFER, NEQUI, DAVIPLATA, DEBIT_CARD, CREDIT_CARD):', 'CASH');
        if (!method) return;
        try {
            await api().post(`/api/v1/billing/invoices/${invoiceId}/pay`, { payment_method: method.toUpperCase() });
            alerts().success('Pago registrado exitosamente.');
            await loadInvoices();
            await openReceipt(invoiceId);
        } catch (err) { alerts().error(err.message || 'Error al registrar el pago.'); }
    }

    async function openReceipt(invoiceId) {
        try {
            const res = await api().get(`/api/v1/billing/invoices/${invoiceId}/receipt`);
            const d = res.data;
            const inv = d.invoice, br = d.branch, cl = d.client, items = d.items || [];
            const html = `
                <div id="printableReceipt" style="font-family:monospace;background:#FFF;padding:18px;border:1px dashed #CBD5E1;border-radius:10px;">
                    <div style="text-align:center;margin-bottom:10px;">
                        <strong style="font-size:1.1rem;">${escapeHtml(br.name)}</strong><br>
                        <small>${escapeHtml(br.address || '')}</small><br>
                        ${br.tax_id ? `<small>NIT/RUT: ${escapeHtml(br.tax_id)}</small><br>` : ''}
                        <strong>RECIBO ${escapeHtml(inv.invoice_number)}</strong><br>
                        <small>${escapeHtml(inv.issued_at)} · ${escapeHtml(inv.billing_status)}</small>
                    </div>
                    <hr style="border:none;border-top:1px dashed #CBD5E1;margin:8px 0;">
                    <div style="font-size:0.84rem;margin-bottom:8px;"><strong>Cliente:</strong> ${escapeHtml(cl.name)}</div>
                    <table style="width:100%;font-size:0.82rem;">
                        ${items.map(it => `<tr><td>${escapeHtml(it.description)} (x${it.quantity})</td><td style="text-align:right;">${formatCOP(it.line_total)}</td></tr>`).join('')}
                    </table>
                    <hr style="border:none;border-top:1px dashed #CBD5E1;margin:8px 0;">
                    <div style="text-align:right;font-size:0.86rem;">
                        <div>Subtotal: ${formatCOP(inv.subtotal_amount)}</div>
                        <div>IVA (${inv.tax_rate}%): ${formatCOP(inv.tax_amount)}</div>
                        <div style="font-size:1.1rem;font-weight:800;">TOTAL: ${formatCOP(inv.grand_total)}</div>
                    </div>
                    <div style="text-align:center;margin-top:10px;font-size:0.78rem;color:#64748B;">${escapeHtml(br.receipt_footer || '')}</div>
                </div>
                <div style="display:flex;align-items:flex-end;justify-content:flex-end;gap:8px;margin-top:12px;flex-wrap:wrap;">
                    <label style="display:flex;flex:1 1 145px;flex-direction:column;gap:4px;font-size:0.75rem;color:#475569;">
                        Formato de papel
                        <select class="form-input" data-receipt-paper style="min-height:44px;">
                            <option value="pos80">POS térmico · 80 mm</option>
                            <option value="pos58">POS térmico · 58 mm</option>
                            <option value="a5">Hoja · A5</option>
                        </select>
                    </label>
                    <button type="button" class="btn btn--secondary" onclick="AdminApp.getModal().close()">Cerrar</button>
                    <button type="button" class="btn btn--primary" onclick="AdminApp.printReceipt(this)">🖨️ Imprimir Recibo</button>
                </div>
            `;
            modal().open({ title: `Recibo ${inv.invoice_number}`, body: html, size: 'md' });
        } catch (err) { alerts().error(err.message); }
    }

    async function loadProducts() {
        try {
            const res = await api().get('/api/v1/catalog/products?limit=200');
            products = Array.isArray(res.data) ? res.data : (res.data?.products || []);
            renderProductCatalog();
        } catch (e) { console.error(e); }
    }

    function renderProductCatalog() {
        const q = (document.getElementById('posProductSearch').value || '').trim().toLowerCase();
        const box = document.getElementById('posProductList');
        const filtered = products.filter(p => !q || `${p.name} ${p.sku || ''}`.toLowerCase().includes(q));
        box.innerHTML = filtered.map(p => {
            const pid = p.product_id || p.id;
            const pPrice = Number(p.unit_price ?? p.sale_price ?? 0);
            return `
            <div style="display:flex;justify-content:space-between;align-items:center;padding:10px;border:1px solid #E2E8F0;border-radius:10px;margin-bottom:8px;">
                <div>
                    <strong>${escapeHtml(p.name)}</strong>
                    <div style="font-size:0.78rem;color:#64748B;">Stock: ${p.current_stock} · ${formatCOP(pPrice)}</div>
                </div>
                <button type="button" class="btn btn--primary btn--sm btn-add-pos" data-pid="${pid}" ${p.current_stock <= 0 ? 'disabled' : ''}>+ Agregar</button>
            </div>
        `;}).join('') || '<div style="color:#64748B;">No hay productos.</div>';

        box.querySelectorAll('.btn-add-pos').forEach(btn => {
            btn.addEventListener('click', () => {
                const prod = products.find(x => Number(x.product_id || x.id) === parseInt(btn.dataset.pid, 10));
                if (!prod) return;
                const pid = prod.product_id || prod.id;
                const pPrice = Number(prod.unit_price ?? prod.sale_price ?? 0);
                const existing = cart.find(c => c.product_id === pid);
                if (existing) {
                    if (existing.quantity < prod.current_stock) existing.quantity += 1;
                } else {
                    cart.push({ product_id: pid, name: prod.name, unit_price: pPrice, quantity: 1, max: Number(prod.current_stock) });
                }
                renderCart();
            });
        });
    }

    function renderCart() {
        const box = document.getElementById('posCartItems');
        if (!cart.length) {
            box.innerHTML = '<div style="color:#64748B;font-size:0.85rem;">Agrega productos desde el catálogo de la izquierda.</div>';
            document.getElementById('posTotalsSummary').innerHTML = '';
            return;
        }
        box.innerHTML = cart.map((c, idx) => `
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px;background:#F8FAFC;border-radius:8px;margin-bottom:6px;">
                <div style="flex:1;"><strong>${escapeHtml(c.name)}</strong><div style="font-size:0.78rem;color:#64748B;">${formatCOP(c.unit_price)} c/u</div></div>
                <input type="number" min="1" max="${c.max}" value="${c.quantity}" data-cart-qty="${idx}" class="form-input" style="width:65px;padding:4px 6px;">
                <strong>${formatCOP(c.unit_price * c.quantity)}</strong>
                <button type="button" class="btn btn--secondary btn--sm" data-cart-del="${idx}">✕</button>
            </div>
        `).join('');

        box.querySelectorAll('[data-cart-qty]').forEach(inp => {
            inp.addEventListener('change', () => {
                const i = parseInt(inp.dataset.cartQty, 10);
                cart[i].quantity = Math.max(1, Math.min(cart[i].max, parseInt(inp.value || '1', 10)));
                renderCart();
            });
        });
        box.querySelectorAll('[data-cart-del]').forEach(btn => {
            btn.addEventListener('click', () => {
                cart.splice(parseInt(btn.dataset.cartDel, 10), 1);
                renderCart();
            });
        });

        const raw = cart.reduce((s, c) => s + (c.unit_price * c.quantity), 0);
        const disc = Math.max(0, Number(document.getElementById('posDiscount').value || 0));
        const net = Math.max(0, raw - disc);
        let tax = 0, total = net;
        if (taxCfg.applies_tax && taxCfg.default_tax_rate > 0) {
            if (taxCfg.tax_included_in_price) {
                const sub = net / (1 + (taxCfg.default_tax_rate / 100));
                tax = net - sub;
            } else {
                tax = net * (taxCfg.default_tax_rate / 100);
                total = net + tax;
            }
        }
        document.getElementById('posTotalsSummary').innerHTML = `
            <div>Base / Neto: <strong>${formatCOP(net)}</strong></div>
            <div>IVA (${taxCfg.applies_tax ? taxCfg.default_tax_rate + '%' : 'No aplica'}): <strong>${formatCOP(tax)}</strong></div>
            <div style="font-size:1.15rem;font-weight:800;color:#0F172A;">Total a Pagar: ${formatCOP(total)}</div>
        `;
    }

    async function submitDirectSale(defer) {
        if (!cart.length) { alerts().error('El carrito está vacío.'); return; }
        try {
            const res = await api().post('/api/v1/billing/invoices/direct', {
                client_profile_id: document.getElementById('posClientSelect').value || null,
                branch_id: 1,
                payment_method: document.getElementById('posPayMethod').value,
                discount_amount: parseFloat(document.getElementById('posDiscount').value || '0'),
                defer_payment: defer,
                items: cart.map(c => ({ item_type: 'PRODUCT', reference_id: c.product_id, quantity: c.quantity, unit_price: c.unit_price }))
            });
            cart = [];
            renderCart();
            alerts().success(defer ? 'Venta guardada como pendiente de cobro.' : 'Venta registrada en ingresos exitosamente.');
            await Promise.all([loadInvoices(), loadProducts()]);
            if (res.data?.invoice_id) await openReceipt(res.data.invoice_id);
        } catch (err) { alerts().error(err.message || 'No se pudo completar la venta.'); }
    }

    async function loadClients() {
        try {
            const res = await api().get('/api/v1/admin/users?role_id=5');
            const list = Array.isArray(res.data) ? res.data : (res.data?.users || []);
            const sel = document.getElementById('posClientSelect');
            list.forEach(c => {
                const opt = document.createElement('option');
                opt.value = c.user_id;
                opt.textContent = `${c.first_name || ''} ${c.last_name || ''} · ${c.phone_number || ''}`.trim();
                sel.appendChild(opt);
            });
        } catch (e) { console.error(e); }
    }

    async function loadTaxSettings() {
        try {
            const res = await api().get('/api/v1/billing/tax-settings?branch_id=1');
            taxCfg = res.data;
            document.getElementById('cfgAppliesTax').checked = !!taxCfg.applies_tax;
            document.getElementById('cfgTaxRate').value = taxCfg.default_tax_rate ?? 19;
            document.getElementById('cfgTaxIncluded').value = taxCfg.tax_included_in_price ? '1' : '0';
            document.getElementById('cfgTaxId').value = taxCfg.tax_id || '';
            document.getElementById('cfgReceiptFooter').value = taxCfg.receipt_footer || '';
        } catch (e) { console.error(e); }
    }

    if (window.AdminApp) init();
    else window.addEventListener('admin-app-ready', init);
})();
</script>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layouts/admin-layout.php';
