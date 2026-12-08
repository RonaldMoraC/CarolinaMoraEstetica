<?php
/**
 * Módulo Unificado: Agenda y Recepción + Workspace Clínico de Atención
 * Estética Carolina Mora - CarolinaMoraEstetica
 */

$defaultAgendaView = $defaultAgendaView ?? 'day';
$pageTitle = 'Agenda y Recepción';
$pageSubtitle = 'Control de citas, check-in, historia clínica en cabina, servicios, productos y facturación.';
$activeModule = 'recepcion';

ob_start();
?>

<style>
.agenda-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
    background: #FFFFFF;
    padding: 14px 18px;
    border-radius: 14px;
    border: 1px solid var(--color-border-light);
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.agenda-tabs {
    display: inline-flex;
    background: #F1F5F9;
    padding: 4px;
    border-radius: 10px;
    gap: 4px;
}
.agenda-sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
.agenda-tab {
    border: none;
    background: transparent;
    padding: 8px 16px;
    min-height: 44px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.875rem;
    color: #475569;
    cursor: pointer;
    transition: all 0.15s ease;
}
.agenda-tab--active {
    background: #FFFFFF;
    color: #0F172A;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.1);
}
.agenda-controls {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    flex: 1 1 660px;
    min-width: 0;
    gap: 8px;
}
.agenda-professional-filter {
    flex: 1 1 190px;
    min-width: 190px;
}
.agenda-professional-filter .form-input {
    width: 100%;
    min-height: 44px;
    padding: 8px 10px;
    font-size: 16px;
}
.agenda-step-controls {
    display: flex;
    flex: 0 0 auto;
    gap: 6px;
}
.agenda-step-controls .btn {
    min-height: 44px;
    padding: 8px 12px;
}
.agenda-date-controls {
    display: flex;
    flex: 0 0 155px;
    min-width: 0;
    align-items: center;
}
#inputDayDate {
    width: 100%;
    min-height: 44px;
    padding: 8px 10px;
    font-size: 16px;
}
#weekRangeLabel {
    max-width: 100%;
    color: #475569;
    font-size: 0.82rem;
    font-weight: 600;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
#btnNewAppointment {
    min-height: 48px;
    padding: 10px 16px;
    font-weight: 700;
    white-space: nowrap;
}
.agenda-toolbar :focus-visible {
    outline: 3px solid #0F766E;
    outline-offset: 2px;
}
@media (max-width: 992px) {
    .agenda-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
        padding: 12px;
        margin-bottom: 14px;
    }
    .agenda-tabs {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        width: 100%;
        max-width: 560px;
        justify-self: center;
    }
    .agenda-tab {
        padding: 10px 8px;
        font-size: 0.8rem;
        line-height: 1.25;
    }
    .agenda-controls {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        justify-content: stretch;
        gap: 8px;
        width: 100%;
    }
    .agenda-professional-filter {
        grid-column: 1 / -1;
        min-width: 0;
        width: 100%;
    }
    .agenda-professional-filter .form-input {
        min-height: 48px;
    }
    .agenda-step-controls {
        display: grid;
        grid-column: 1 / -1;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
        width: 100%;
        max-width: 560px;
        justify-self: center;
    }
    .agenda-step-controls .btn {
        width: 100%;
        min-width: 0;
        min-height: 48px;
        padding: 8px 4px;
        white-space: nowrap;
    }
    .agenda-date-controls {
        grid-column: span 3;
        width: 100%;
        min-height: 48px;
    }
    .agenda-controls--week .agenda-date-controls {
        grid-column: 1 / -1;
    }
    #inputDayDate {
        min-height: 48px;
    }
    #weekRangeLabel {
        padding: 8px 0;
    }
    #btnNewAppointment {
        grid-column: span 3;
        width: 100%;
        min-height: 48px;
        padding: 10px 8px;
        white-space: normal;
    }
}
.new-appointment-form .form-input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 11px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-size: 16px;
    line-height: 1.4;
}
.new-appointment-form .form-input:focus,
.new-appointment-form button:focus-visible,
.new-appointment-form .new-srv-check:focus-visible {
    outline: 2px solid #0EA5E9;
    outline-offset: 2px;
    border-color: #0EA5E9;
}
.new-appt-client-field {
    margin-bottom: 14px;
}
.new-appt-field-label,
.new-appt-section-label {
    display: block;
    margin-bottom: 6px;
    color: #334155;
    font-size: 0.88rem;
    font-weight: 700;
}
.new-appt-search-status {
    min-height: 20px;
    margin: -1px 0 8px;
    color: #64748B;
    font-size: 0.78rem;
    line-height: 1.4;
}
.new-appt-services {
    min-width: 0;
    margin: 0 0 14px;
    padding: 0;
    border: 0;
}
.new-appt-section-label span {
    display: block;
    margin-top: 2px;
    color: #64748B;
    font-size: 0.78rem;
    font-weight: 400;
}
.new-appt-services-list {
    max-height: 240px;
    overflow-y: auto;
    padding: 2px 4px 2px 2px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #F8FAFC;
    overscroll-behavior: contain;
}
.new-appt-service-option {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    min-height: 52px;
    margin-bottom: 6px;
    padding: 9px 10px;
    border: 1px solid #E2E8F0;
    border-radius: 8px;
    background: #FFFFFF;
    cursor: pointer;
}
.new-appt-service-option:last-child {
    margin-bottom: 0;
}
.new-appt-service-option__info {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.new-appt-service-option__info input {
    flex: 0 0 20px;
    width: 20px;
    height: 20px;
    accent-color: #0F766E;
}
.new-appt-service-option__name {
    min-width: 0;
    overflow-wrap: anywhere;
    color: #0F172A;
    font-size: 0.88rem;
    font-weight: 600;
}
.new-appt-service-option__duration {
    display: block;
    margin-top: 2px;
    color: #64748B;
    font-size: 0.76rem;
    font-weight: 400;
}
.new-appt-service-option__price {
    flex: 0 0 auto;
    color: #0F766E;
    font-size: 0.84rem;
    white-space: nowrap;
}
.new-appt-summary {
    margin-top: 8px;
    padding: 12px;
    border: 1px solid #BAE6FD;
    border-radius: 9px;
    background: #F0F9FF;
    color: #0F172A;
    font-size: 0.9rem;
    font-weight: 700;
}
.new-appt-schedule-grid,
.new-appt-actions {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
    margin-bottom: 14px;
}
.new-appt-actions {
    margin-bottom: 0;
}
.new-appt-actions button {
    width: 100%;
    min-height: 48px;
}
.new-appt-client-heading {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
}
.new-appt-client-heading label {
    font-weight: 700;
    font-size: 0.9rem;
}
.new-appt-client-heading .btn-xs {
    min-height: 44px;
    padding: 8px 12px;
}
.quick-client-box {
    margin-bottom: 14px;
    padding: 16px;
    border: 1px solid #CBD5E1;
    border-left: 4px solid #0891B2;
    border-radius: 12px;
    background: #F8FAFC;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
}
.quick-client-box[hidden] {
    display: none;
}
.quick-client-box__header {
    margin-bottom: 14px;
}
.quick-client-box__title {
    display: block;
    color: #0F172A;
    font-size: 1rem;
    font-weight: 700;
}
.quick-client-box__description {
    margin-top: 3px;
    color: #64748B;
    font-size: 0.82rem;
    line-height: 1.45;
}
.quick-client-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
}
.quick-client-field {
    min-width: 0;
}
.quick-client-field label {
    display: block;
    margin-bottom: 6px;
    color: #334155;
    font-size: 0.82rem;
    font-weight: 700;
}
.quick-client-box .form-input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 11px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-size: 16px;
    line-height: 1.4;
}
.quick-client-box .form-input:focus,
.quick-client-box button:focus-visible,
.new-appt-client-heading button:focus-visible {
    outline: 2px solid #0EA5E9;
    outline-offset: 2px;
    border-color: #0EA5E9;
}
.quick-client-actions {
    margin-top: 14px;
}
.quick-client-actions button {
    width: 100%;
    min-height: 48px;
}
.quick-client-feedback {
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 0.86rem;
    line-height: 1.45;
}
.quick-client-feedback[hidden] {
    display: none;
}
.quick-client-feedback--error {
    border: 1px solid #FECACA;
    background: #FEF2F2;
    color: #B91C1C;
}
@media (min-width: 560px) {
    .quick-client-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .new-appt-schedule-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .new-appt-actions {
        display: flex;
        justify-content: flex-end;
    }
    .new-appt-actions button {
        width: auto;
    }
}
.kpi-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}
.kpi-mini {
    background: #FFFFFF;
    border-radius: 12px;
    padding: 14px 16px;
    border: 1px solid var(--color-border-light);
    border-left: 4px solid var(--kpi-color, #00D2D3);
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03);
}
.kpi-mini__label {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #64748B;
    font-weight: 700;
    margin-bottom: 4px;
}
.kpi-mini__val {
    font-size: 1.5rem;
    font-weight: 800;
    color: #0F172A;
}
@media (max-width: 480px) {
    .kpi-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 14px;
    }
    .kpi-mini {
        min-width: 0;
        padding: 10px 12px;
    }
    .kpi-mini:last-child {
        grid-column: 1 / -1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .kpi-mini:last-child .kpi-mini__label {
        margin: 0;
    }
    .kpi-mini:last-child .kpi-mini__val {
        margin-left: auto;
        font-size: 1.25rem;
        text-align: right;
    }
}

/* Vista Día (Tabla + Móvil) */
.agenda-day-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--color-border-light);
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
}
.agenda-day-header {
    padding: 14px 18px;
    border-bottom: 1px solid var(--color-border-light);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.action-group {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}
.btn-xs {
    padding: 6px 10px;
    font-size: 0.78rem;
    font-weight: 600;
    border-radius: 8px;
    border: 1px solid transparent;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all 0.15s ease;
}
.btn-xs:hover { filter: brightness(0.95); }
.btn-xs--cyan { background: #E0F2FE; color: #0369A1; border-color: #BAE6FD; }
.btn-xs--indigo { background: #EEF2FF; color: #4338CA; border-color: #C7D2FE; }
.btn-xs--purple { background: #F3E8FF; color: #7E22CE; border-color: #E9D5FF; }
.btn-xs--green { background: #DCFCE7; color: #15803D; border-color: #BBF7D0; }
.btn-xs--amber { background: #FEF3C7; color: #B45309; border-color: #FDE68A; }
.btn-xs--red { background: #FEE2E2; color: #B91C1C; border-color: #FECACA; }
.btn-xs--slate { background: #F1F5F9; color: #334155; border-color: #CBD5E1; }

/* Vista Calendario Semanal */
.cal-layout {
    display: grid;
    grid-template-columns: 1fr 330px;
    gap: 16px;
    align-items: start;
}
@media (max-width: 1100px) {
    .cal-layout { grid-template-columns: 1fr; }
}
.cal-grid-wrap {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--color-border-light);
    overflow-x: auto;
}
.cal-table {
    width: 100%;
    min-width: 780px;
    border-collapse: collapse;
    table-layout: fixed;
}
.cal-table th {
    background: #F8FAFC;
    padding: 10px 6px;
    font-size: 0.78rem;
    font-weight: 700;
    color: #334155;
    border-bottom: 1px solid #E2E8F0;
    border-right: 1px solid #E2E8F0;
    text-align: center;
}
.cal-table th.cal-hour-col { width: 72px; }
.cal-table td {
    height: 46px;
    border-bottom: 1px solid #F1F5F9;
    border-right: 1px solid #F1F5F9;
    vertical-align: top;
    position: relative;
    padding: 2px;
}
.cal-table td.cal-hour-cell {
    font-size: 0.72rem;
    color: #64748B;
    text-align: center;
    vertical-align: middle;
    background: #FAFAFA;
    font-weight: 600;
}
.cal-slot-btn {
    width: 100%;
    height: 100%;
    border: none;
    background: transparent;
    cursor: pointer;
    border-radius: 6px;
}
.cal-slot-btn:hover { background: rgba(0, 210, 211, 0.08); }
.cal-event {
    position: relative;
    z-index: 2;
    padding: 5px 7px;
    border-radius: 8px;
    font-size: 0.74rem;
    line-height: 1.25;
    cursor: pointer;
    border-left: 4px solid #0EA5E9;
    background: #E0F2FE;
    color: #0C4A6E;
    margin-bottom: 2px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
    overflow: hidden;
}
.cal-event--CONFIRMED { background: #DCFCE7; border-left-color: #16A34A; color: #14532D; }
.cal-event--CHECKED_IN { background: #E0F2FE; border-left-color: #0284C7; color: #0C4A6E; }
.cal-event--IN_PROGRESS { background: #F3E8FF; border-left-color: #9333EA; color: #581C87; }
.cal-event--COMPLETED { background: #F1F5F9; border-left-color: #475569; color: #334155; }
.cal-event--CANCELLED, .cal-event--NOSHOW { background: #FEE2E2; border-left-color: #DC2626; color: #7F1D1D; opacity: 0.75; }

.cal-detail-card {
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--color-border-light);
    padding: 18px;
    position: sticky;
    top: 16px;
}

/* Workspace de 4 Pestañas */
.ws-header-banner {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    background: linear-gradient(135deg, #0F172A, #1E293B);
    color: #FFFFFF;
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 14px;
}
.ws-header-meta {
    display: flex;
    flex-direction: column;
    gap: 2px;
    flex: 1 1 auto;
    min-width: 0;
    font-size: 0.82rem;
    opacity: 0.9;
}
.ws-header-total {
    display: flex;
    align-items: baseline;
    gap: 10px;
    margin-left: auto;
    white-space: nowrap;
}
.ws-header-total__label {
    font-size: 0.78rem;
    font-weight: 700;
    opacity: 0.85;
    text-transform: uppercase;
}
.ws-header-total__value {
    color: #38BDF8;
    font-size: 1.3rem;
    font-weight: 800;
}
.ws-tabs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    border-bottom: 2px solid #E2E8F0;
    margin-bottom: 16px;
    padding-bottom: 8px;
}
.ws-tab-btn {
    border: none;
    background: #F1F5F9;
    color: #475569;
    min-height: 48px;
    padding: 8px 10px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 0.8rem;
    cursor: pointer;
}
.ws-tab-btn--active {
    background: #0F172A;
    color: #FFFFFF;
}
.ws-panel { display: none; }
.ws-panel--active { display: block; }
.ws-panel .form-input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 11px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-size: 16px;
    line-height: 1.4;
}
.ws-panel .form-input:focus,
.ws-photo-input:focus-visible {
    outline: 2px solid #0EA5E9;
    outline-offset: 2px;
    border-color: #0EA5E9;
}
.ws-panel textarea.form-input {
    min-height: 112px;
    resize: vertical;
}
.ws-panel button {
    min-height: 44px;
}
.ws-panel button:focus-visible,
.ws-tab-btn:focus-visible {
    outline: 2px solid #0EA5E9;
    outline-offset: 2px;
}
.ws-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 14px;
}
.ws-clinical-profile-grid,
.ws-history-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 10px;
    margin-bottom: 10px;
}
.ws-clinical-profile-actions,
.ws-form-actions,
.ws-photo-upload,
.ws-add-service-form,
.ws-add-product-form,
.ws-billing-payment-form,
.ws-billing-actions {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 10px;
    align-items: end;
}
.ws-clinical-profile-actions > div {
    min-width: 0;
}
.ws-photo-heading {
    margin-bottom: 10px;
    line-height: 1.4;
}
.ws-form-actions > button,
.ws-clinical-profile-actions > button,
.ws-photo-upload > button,
.ws-add-service-form > button,
.ws-add-product-form > button,
.ws-billing-actions > button {
    width: 100%;
}
.ws-field-label {
    display: block;
    margin-bottom: 6px;
    color: #334155;
    font-size: 0.82rem;
    font-weight: 700;
}
.ws-field-hint {
    margin-top: 6px;
    color: #64748B;
    font-size: 0.78rem;
    line-height: 1.4;
}
.ws-photo-input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 52px;
    padding: 8px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    color: #334155;
    font: inherit;
    font-size: 16px;
}
.ws-photo-input::file-selector-button {
    min-height: 36px;
    margin-right: 10px;
    padding: 6px 12px;
    border: 0;
    border-radius: 6px;
    background: #E0F2FE;
    color: #075985;
    font: inherit;
    font-weight: 700;
}
.ws-photo-input::-webkit-file-upload-button {
    min-height: 36px;
    margin-right: 10px;
    padding: 6px 12px;
    border: 0;
    border-radius: 6px;
    background: #E0F2FE;
    color: #075985;
    font: inherit;
    font-weight: 700;
}
.ws-add-service-form,
.ws-add-product-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    margin-top: 12px;
}
.ws-add-service-form__select,
.ws-add-service-form__search,
.ws-add-service-form > button,
.ws-add-product-form__select,
.ws-add-product-form > button {
    grid-column: 1 / -1;
}
.ws-service-actions {
    width: 100%;
}
.ws-service-actions > button {
    flex: 1 1 0;
}
.ws-billing-summary,
.ws-billing-payment-form {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
}
.ws-billing-total {
    text-align: left;
}
.ws-billing-actions {
    margin-top: 12px;
}
.ws-billing-actions > button {
    white-space: normal;
}
.ws-alert-allergies {
    background: #FEF2F2;
    border: 1px solid #FECACA;
    border-left: 4px solid #DC2626;
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 14px;
}
.ws-media-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
    gap: 10px;
    margin-top: 10px;
}
.ws-media-item {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #CBD5E1;
    background: #FFF;
}
.ws-media-item img {
    width: 100%;
    height: 90px;
    object-fit: cover;
    display: block;
}
.ws-list-row {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    margin-bottom: 8px;
}
.ws-service-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}
.ws-remove-button {
    min-height: 40px;
    padding: 8px 12px;
    background: #FEF2F2;
    border: 1px solid #FECACA;
    color: #B91C1C;
}
.ws-add-service-form {
    display: grid;
    gap: 8px;
    align-items: end;
    margin-top: 10px;
}
.ws-services-feedback {
    margin-top: 10px;
    padding: 9px 11px;
    border-radius: 8px;
    font-size: 0.84rem;
}
.ws-services-feedback[hidden] {
    display: none;
}
.ws-services-feedback--success {
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    color: #047857;
}
.ws-services-feedback--error {
    background: #FEF2F2;
    border: 1px solid #FECACA;
    color: #B91C1C;
}
.ws-inline-feedback {
    margin-top: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 0.86rem;
    line-height: 1.45;
}
.ws-inline-feedback[hidden] {
    display: none;
}
.ws-inline-feedback--success {
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    color: #047857;
}
.ws-inline-feedback--error {
    background: #FEF2F2;
    border: 1px solid #FECACA;
    color: #B91C1C;
}
.mobile-cards { display: none; padding: 12px; gap: 10px; }
@media (max-width: 820px) {
    .desktop-table-wrap { display: none; }
    .mobile-cards { display: flex; flex-direction: column; }
}
@media (min-width: 720px) {
    .ws-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }
    .ws-tab-btn {
        min-height: 44px;
        padding: 8px 14px;
        font-size: 0.84rem;
    }
    .ws-clinical-profile-grid,
    .ws-history-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ws-clinical-profile-actions {
        display: flex;
        flex-direction: row;
    }
    .ws-clinical-profile-actions > div {
        flex: 1 1 auto;
    }
    .ws-clinical-profile-actions .form-input {
        width: 100%;
    }
    .ws-form-actions {
        display: flex;
        justify-content: flex-end;
    }
    .ws-form-actions > button,
    .ws-clinical-profile-actions > button,
    .ws-photo-upload > button,
    .ws-add-service-form > button,
    .ws-add-product-form > button,
    .ws-billing-actions > button {
        width: auto;
    }
    .ws-photo-upload {
        grid-template-columns: minmax(0, 1fr) auto;
    }
    .ws-add-service-form {
        grid-template-columns: minmax(0, 2fr) minmax(120px, 1fr) minmax(140px, 1.5fr) auto;
    }
    .ws-add-service-form__select,
    .ws-add-service-form > button,
    .ws-add-product-form__select,
    .ws-add-product-form > button {
        grid-column: auto;
    }
    .ws-add-product-form {
        grid-template-columns: minmax(0, 2fr) 80px 120px auto;
    }
    .ws-billing-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ws-billing-payment-form {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .ws-billing-total {
        text-align: right;
    }
    .ws-billing-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
    }
}
@media (max-width: 480px) {
    .ws-header-banner {
        padding: 10px 12px;
        gap: 8px;
    }
    .ws-header-meta {
        flex-basis: 100%;
        font-size: 0.76rem;
    }
    .ws-header-total {
        width: 100%;
        justify-content: space-between;
        margin-left: 0;
    }
    .ws-panel .ws-box,
    .ws-panel .ws-alert-allergies {
        padding: 12px;
    }
}
.m-cita-card {
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    padding: 14px;
    background: #FFFFFF;
}
</style>

<div class="agenda-toolbar">
    <div class="agenda-tabs" role="group" aria-label="Vista de la agenda">
        <button type="button" class="agenda-tab" id="tabDayView" data-view="day" aria-pressed="true" aria-controls="sectionDayView">Hoy / Recepción</button>
        <button type="button" class="agenda-tab" id="tabWeekView" data-view="week" aria-pressed="false" aria-controls="sectionWeekView">Calendario Semanal</button>
    </div>

    <div class="agenda-controls">
        <div class="agenda-professional-filter">
            <label class="agenda-sr-only" for="filterProfessional">Filtrar por profesional</label>
            <select id="filterProfessional" class="form-input">
                <option value="">Todos los profesionales</option>
            </select>
        </div>

        <div class="agenda-step-controls" role="group" aria-label="Navegar por fechas">
            <button type="button" class="btn btn--secondary btn--sm" id="btnNavPrev" aria-label="Ir al periodo anterior">&larr; Anterior</button>
            <button type="button" class="btn btn--secondary btn--sm" id="btnNavToday" aria-label="Ir a hoy">Hoy</button>
            <button type="button" class="btn btn--secondary btn--sm" id="btnNavNext" aria-label="Ir al periodo siguiente">Siguiente &rarr;</button>
        </div>

        <div class="agenda-date-controls">
            <label class="agenda-sr-only" for="inputDayDate">Elegir fecha de la agenda</label>
            <input type="date" id="inputDayDate" class="form-input">
            <span id="weekRangeLabel" style="display:none;"></span>
        </div>

        <button type="button" class="btn btn--primary" id="btnNewAppointment">
            + Nueva Cita
        </button>
    </div>
</div>

<!-- KPIs dinámicos -->
<div class="kpi-strip">
    <div class="kpi-mini" style="--kpi-color:#0EA5E9;">
        <div class="kpi-mini__label">Citas en Vista</div>
        <div class="kpi-mini__val" id="kpiTotal">0</div>
    </div>
    <div class="kpi-mini" style="--kpi-color:#F59E0B;">
        <div class="kpi-mini__label">En Recepción (Llegó)</div>
        <div class="kpi-mini__val" id="kpiCheckedIn">0</div>
    </div>
    <div class="kpi-mini" style="--kpi-color:#9333EA;">
        <div class="kpi-mini__label">En Atención</div>
        <div class="kpi-mini__val" id="kpiInProgress">0</div>
    </div>
    <div class="kpi-mini" style="--kpi-color:#16A34A;">
        <div class="kpi-mini__label">Completadas</div>
        <div class="kpi-mini__val" id="kpiCompleted">0</div>
    </div>
    <div class="kpi-mini" style="--kpi-color:#0F172A;">
        <div class="kpi-mini__label">Valor Estimado</div>
        <div class="kpi-mini__val" id="kpiAmount">$0</div>
    </div>
</div>

<!-- VISTA DÍA / RECEPCIÓN -->
<section id="sectionDayView">
    <div class="agenda-day-card">
        <div class="agenda-day-header">
            <div>
                <strong id="dayTitleLabel" style="font-size:1rem;color:#0F172A;">Agenda del día</strong>
                <span id="dayCountSubtitle" style="margin-left:8px;font-size:0.82rem;color:#64748B;"></span>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <input type="text" id="inputSearchDay" class="form-input" placeholder="Buscar cliente o servicio..." style="width:220px;padding:6px 10px;">
            </div>
        </div>

        <div class="desktop-table-wrap">
            <table class="table" style="width:100%;">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Paciente / Cliente</th>
                        <th>Servicios y Adicionales</th>
                        <th>Especialista</th>
                        <th>Total</th>
                        <th>Estado</th>
                        <th>Acciones Rápidas</th>
                    </tr>
                </thead>
                <tbody id="dayTableBody">
                    <tr><td colspan="7" style="text-align:center;padding:28px;color:#64748B;">Cargando citas...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="mobile-cards" id="dayMobileCards"></div>
    </div>
</section>

<!-- VISTA CALENDARIO SEMANAL -->
<section id="sectionWeekView" style="display:none;">
    <div class="cal-layout">
        <div class="cal-grid-wrap">
            <table class="cal-table" id="calTable">
                <thead id="calTableHead"></thead>
                <tbody id="calTableBody"></tbody>
            </table>
        </div>

        <aside class="cal-detail-card" id="calDetailPanel">
            <h3 style="margin:0 0 8px 0;font-size:1rem;">Detalles de la Cita</h3>
            <p style="font-size:0.85rem;color:#64748B;margin:0;">
                Selecciona cualquier cita del calendario para gestionar llegada, atención clínica, cambio de servicios, productos o cobro. Haz clic en una hora vacía para agendar.
            </p>
        </aside>
    </div>
</section>

<script>
(function() {
    const DEFAULT_VIEW = <?= json_encode($defaultAgendaView === 'week' ? 'week' : 'day') ?>;
    const APP_BASE = <?= json_encode(\App\Infrastructure\Shared\Utils\AppPath::url('')) ?>;

    const STATUS_MAP = {
        PENDING:     { label: 'Programada',   badge: 'badge--warning' },
        CONFIRMED:   { label: 'Confirmada',   badge: 'badge--success' },
        CHECKED_IN:  { label: 'En Recepción', badge: 'badge--info' },
        IN_PROGRESS: { label: 'En Atención',  badge: 'badge--purple' },
        COMPLETED:   { label: 'Completada',   badge: 'badge--success' },
        CANCELLED:   { label: 'Cancelada',    badge: 'badge--danger' },
        NOSHOW:      { label: 'No Asistió',   badge: 'badge--danger' }
    };

    let currentView = DEFAULT_VIEW;
    let selectedDate = window.getBogotaDateStr ? window.getBogotaDateStr() : new Date().toISOString().slice(0, 10);
    let appointments = [];
    let professionals = [];
    let allServices = [];
    let allProducts = [];
    let selectedAppointmentId = null;

    function api() { return AdminApp.getApi(); }
    function alerts() { return AdminApp.getAlerts(); }
    function modal() { return AdminApp.getModal(); }

    function parseLocalYmd(ymd) {
        const [y, m, d] = ymd.split('-').map(Number);
        return new Date(y, m - 1, d, 12, 0, 0);
    }

    function formatYmd(dt) {
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function addDays(ymd, days) {
        const dt = parseLocalYmd(ymd);
        dt.setDate(dt.getDate() + days);
        return formatYmd(dt);
    }

    function getMondayOfWeek(ymd) {
        const dt = parseLocalYmd(ymd);
        const day = dt.getDay(); // 0=Dom, 1=Lun
        const diff = day === 0 ? -6 : 1 - day;
        dt.setDate(dt.getDate() + diff);
        return formatYmd(dt);
    }

    function formatTime12(ts) {
        if (!ts) return '--:--';
        const parts = ts.split(' ');
        const hm = (parts[1] || ts).slice(0, 5);
        const [hStr, mStr] = hm.split(':');
        let h = parseInt(hStr, 10);
        const ampm = h >= 12 ? 'p. m.' : 'a. m.';
        if (h === 0) h = 12;
        else if (h > 12) h -= 12;
        return `${String(h).padStart(2, '0')}:${mStr} ${ampm}`;
    }

    function formatLongDate(ymd) {
        const dt = parseLocalYmd(ymd);
        return dt.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    async function init() {
        await Promise.all([loadProfessionals(), loadServices(), loadProducts()]);
        setView(currentView);
        bindGlobalEvents();
        if (new URLSearchParams(window.location.search).has('client_id')) {
            await openNewAppointmentModal();
        }
    }

    async function loadProfessionals() {
        try {
            const res = await api().get('/api/v1/catalog/professionals');
            professionals = Array.isArray(res.data) ? res.data : (res.data?.professionals || []);
            const sel = document.getElementById('filterProfessional');
            professionals.forEach(p => {
                const pid = p.professional_profile_id || p.user_id || p.id;
                const pname = p.full_name || `${p.first_name || ''} ${p.last_name || ''}`.trim();
                const opt = document.createElement('option');
                opt.value = pid;
                opt.textContent = pname;
                sel.appendChild(opt);
            });
        } catch (e) { console.error(e); }
    }

    async function loadServices() {
        try {
            allServices = [];
            let page = 1;
            let totalPages = 1;
            do {
                const res = await api().get(`/api/v1/catalog/services?page=${page}&per_page=100&is_active=true`);
                if (!res.success) throw new Error('El catálogo no respondió correctamente.');
                allServices = allServices.concat(Array.isArray(res.data) ? res.data : []);
                totalPages = Number(res.meta?.total_pages || 1);
                page += 1;
            } while (page <= totalPages);
        } catch (e) {
            console.error('No se pudo cargar el catálogo de servicios:', e);
            alerts().error('No se pudo cargar el catálogo completo de servicios.');
        }
    }

    async function loadProducts() {
        try {
            const res = await api().get('/api/v1/catalog/products?limit=200');
            allProducts = Array.isArray(res.data) ? res.data : (res.data?.products || []);
        } catch (e) { console.error(e); }
    }

    function bindGlobalEvents() {
        document.getElementById('tabDayView').addEventListener('click', () => setView('day'));
        document.getElementById('tabWeekView').addEventListener('click', () => setView('week'));
        document.getElementById('filterProfessional').addEventListener('change', () => loadAppointments());
        document.getElementById('inputDayDate').addEventListener('change', (e) => {
            if (e.target.value) {
                selectedDate = e.target.value;
                loadAppointments();
            }
        });
        document.getElementById('btnNavPrev').addEventListener('click', () => {
            selectedDate = addDays(selectedDate, currentView === 'week' ? -7 : -1);
            loadAppointments();
        });
        document.getElementById('btnNavToday').addEventListener('click', () => {
            selectedDate = window.getBogotaDateStr ? window.getBogotaDateStr() : formatYmd(new Date());
            loadAppointments();
        });
        document.getElementById('btnNavNext').addEventListener('click', () => {
            selectedDate = addDays(selectedDate, currentView === 'week' ? 7 : 1);
            loadAppointments();
        });
        document.getElementById('inputSearchDay').addEventListener('input', () => renderDayView());
        document.getElementById('btnNewAppointment').addEventListener('click', () => openNewAppointmentModal());
    }

    function setView(view) {
        currentView = view;
        document.getElementById('tabDayView').classList.toggle('agenda-tab--active', view === 'day');
        document.getElementById('tabWeekView').classList.toggle('agenda-tab--active', view === 'week');
        document.getElementById('tabDayView').setAttribute('aria-pressed', String(view === 'day'));
        document.getElementById('tabWeekView').setAttribute('aria-pressed', String(view === 'week'));
        document.getElementById('sectionDayView').style.display = view === 'day' ? 'block' : 'none';
        document.getElementById('sectionWeekView').style.display = view === 'week' ? 'block' : 'none';
        document.getElementById('inputDayDate').style.display = view === 'day' ? 'inline-block' : 'none';
        document.getElementById('weekRangeLabel').style.display = view === 'week' ? 'inline-block' : 'none';
        document.querySelector('.agenda-controls').classList.toggle('agenda-controls--week', view === 'week');
        loadAppointments();
    }

    async function loadAppointments() {
        document.getElementById('inputDayDate').value = selectedDate;
        const profId = document.getElementById('filterProfessional').value;
        const profQuery = profId ? `&professional_id=${encodeURIComponent(profId)}` : '';

        let url;
        if (currentView === 'day') {
            url = `/api/v1/booking/appointments?date=${selectedDate}${profQuery}`;
        } else {
            const mon = getMondayOfWeek(selectedDate);
            const sat = addDays(mon, 5);
            document.getElementById('weekRangeLabel').textContent = `${mon} al ${sat}`;
            url = `/api/v1/booking/appointments?date_start=${mon}&date_end=${sat}${profQuery}`;
        }

        try {
            const res = await api().get(url);
            appointments = Array.isArray(res.data) ? res.data : [];
            updateKpis();
            if (currentView === 'day') {
                renderDayView();
            } else {
                renderWeekView();
            }
        } catch (err) {
            alerts().error(err.message || 'No se pudieron cargar las citas.');
        }
    }

    function updateKpis() {
        const total = appointments.length;
        const checkedIn = appointments.filter(a => a.status_code === 'CHECKED_IN').length;
        const inProgress = appointments.filter(a => a.status_code === 'IN_PROGRESS').length;
        const completed = appointments.filter(a => a.status_code === 'COMPLETED').length;
        const sum = appointments
            .filter(a => !['CANCELLED', 'NOSHOW'].includes(a.status_code))
            .reduce((acc, a) => acc + Number(a.computed_total ?? a.final_price ?? 0), 0);

        document.getElementById('kpiTotal').textContent = total;
        document.getElementById('kpiCheckedIn').textContent = checkedIn;
        document.getElementById('kpiInProgress').textContent = inProgress;
        document.getElementById('kpiCompleted').textContent = completed;
        document.getElementById('kpiAmount').textContent = formatCOP(sum);
    }

    function buildActionButtons(a) {
        const id = a.appointment_id;
        const st = a.status_code;
        const btns = [];

        if (st === 'PENDING' || st === 'CONFIRMED') {
            btns.push(`<button class="btn-xs btn-xs--cyan" data-action="check-in" data-id="${id}">✓ Llegó</button>`);
            btns.push(`<button class="btn-xs btn-xs--purple" data-action="start-open" data-id="${id}">▶ Atender</button>`);
            btns.push(`<button class="btn-xs btn-xs--amber" data-action="noshow" data-id="${id}">No Asistió</button>`);
            btns.push(`<button class="btn-xs btn-xs--red" data-action="cancel" data-id="${id}">Cancelar</button>`);
        } else if (st === 'CHECKED_IN') {
            btns.push(`<button class="btn-xs btn-xs--purple" data-action="start-open" data-id="${id}">▶ Iniciar Atención</button>`);
            btns.push(`<button class="btn-xs btn-xs--indigo" data-action="workspace" data-id="${id}">📋 Ficha</button>`);
            btns.push(`<button class="btn-xs btn-xs--amber" data-action="noshow" data-id="${id}">No Asistió</button>`);
            btns.push(`<button class="btn-xs btn-xs--red" data-action="cancel" data-id="${id}">Cancelar</button>`);
        } else if (st === 'IN_PROGRESS') {
            btns.push(`<button class="btn-xs btn-xs--purple" data-action="workspace" data-id="${id}">📋 Ficha / Editar</button>`);
            btns.push(`<button class="btn-xs btn-xs--green" data-action="complete-bill" data-id="${id}">✓ Finalizar y Cobrar</button>`);
        } else if (st === 'COMPLETED') {
            btns.push(`<button class="btn-xs btn-xs--indigo" data-action="workspace" data-id="${id}">📋 Ver Ficha</button>`);
            if (a.invoice_id) {
                if (a.billing_status === 'PAID') {
                    btns.push(`<button class="btn-xs btn-xs--slate" data-action="receipt" data-invoice="${a.invoice_id}">🧾 Recibo</button>`);
                } else {
                    btns.push(`<button class="btn-xs btn-xs--green" data-action="workspace-bill" data-id="${id}">💳 Cobrar Pendiente</button>`);
                }
            } else {
                btns.push(`<button class="btn-xs btn-xs--green" data-action="workspace-bill" data-id="${id}">💳 Facturar</button>`);
            }
        }
        return btns.join('');
    }

    function renderDayView() {
        document.getElementById('dayTitleLabel').textContent = formatLongDate(selectedDate);
        const query = (document.getElementById('inputSearchDay').value || '').trim().toLowerCase();
        const filtered = appointments.filter(a => {
            if (!query) return true;
            const hay = `${a.client_name || ''} ${a.service_name || ''} ${a.professional_name || ''} ${a.client_phone || ''}`.toLowerCase();
            return hay.includes(query);
        });

        document.getElementById('dayCountSubtitle').textContent = `${filtered.length} cita(s)`;
        const tbody = document.getElementById('dayTableBody');
        const mobile = document.getElementById('dayMobileCards');

        if (!filtered.length) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:30px;color:#64748B;">No hay citas registradas para esta fecha.</td></tr>`;
            mobile.innerHTML = `<div style="text-align:center;padding:24px;color:#64748B;">No hay citas registradas para esta fecha.</div>`;
            return;
        }

        tbody.innerHTML = filtered.map(a => {
            const stInfo = STATUS_MAP[a.status_code] || { label: a.status_code, badge: 'badge--warning' };
            const servicesList = (a.services && a.services.length)
                ? a.services.map(s => escapeHtml(s.name)).join(', ')
                : escapeHtml(a.service_name || 'Sin servicio');
            const extrasBadge = (a.extra_services_count > 0 || a.products_count > 0)
                ? `<div style="margin-top:4px;font-size:0.75rem;color:#64748B;">+${a.extra_services_count || 0} extra(s), ${a.products_count || 0} prod.</div>`
                : '';
            const total = Number(a.computed_total ?? a.final_price ?? 0);

            return `
                <tr>
                    <td>
                        <strong>${formatTime12(a.scheduled_timestamp)}</strong>
                        <div style="font-size:0.75rem;color:#64748B;">${a.duration_minutes || 60} min</div>
                    </td>
                    <td>
                        <strong>${escapeHtml(a.client_name || 'Cliente')}</strong>
                        <div style="font-size:0.78rem;color:#64748B;">${escapeHtml(a.client_phone || '')}</div>
                    </td>
                    <td>${servicesList}${extrasBadge}</td>
                    <td>${escapeHtml(a.professional_name || '')}</td>
                    <td><strong>${formatCOP(total)}</strong></td>
                    <td><span class="badge ${stInfo.badge}">${escapeHtml(stInfo.label)}</span></td>
                    <td><div class="action-group">${buildActionButtons(a)}</div></td>
                </tr>
            `;
        }).join('');

        mobile.innerHTML = filtered.map(a => {
            const stInfo = STATUS_MAP[a.status_code] || { label: a.status_code, badge: 'badge--warning' };
            const total = Number(a.computed_total ?? a.final_price ?? 0);
            return `
                <div class="m-cita-card">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                        <strong>${formatTime12(a.scheduled_timestamp)} · ${escapeHtml(a.client_name || '')}</strong>
                        <span class="badge ${stInfo.badge}">${escapeHtml(stInfo.label)}</span>
                    </div>
                    <div style="font-size:0.84rem;color:#475569;margin-bottom:8px;">
                        ${escapeHtml(a.service_name || '')} · <strong>${formatCOP(total)}</strong> · ${escapeHtml(a.professional_name || '')}
                    </div>
                    <div class="action-group">${buildActionButtons(a)}</div>
                </div>
            `;
        }).join('');

        bindActionButtons(tbody);
        bindActionButtons(mobile);
    }

    function renderWeekView() {
        const mon = getMondayOfWeek(selectedDate);
        const days = Array.from({ length: 6 }, (_, i) => addDays(mon, i));

        const thead = document.getElementById('calTableHead');
        thead.innerHTML = `<tr><th class="cal-hour-col">Hora</th>${days.map(d => {
            const dt = parseLocalYmd(d);
            const label = dt.toLocaleDateString('es-CO', { weekday: 'short', day: 'numeric', month: 'short' });
            return `<th>${escapeHtml(label)}</th>`;
        }).join('')}</tr>`;

        const tbody = document.getElementById('calTableBody');
        let html = '';
        for (let hour = 7; hour <= 19; hour++) {
            const hourStr = String(hour).padStart(2, '0');
            const label12 = formatTime12(`${hourStr}:00:00`);
            html += `<tr><td class="cal-hour-cell">${label12}</td>`;
            days.forEach(d => {
                const slotEvents = appointments.filter(a => {
                    if (!a.scheduled_timestamp) return false;
                    const [aDate, aTime] = a.scheduled_timestamp.split(' ');
                    if (aDate !== d) return false;
                    return parseInt((aTime || '00').slice(0, 2), 10) === hour;
                });

                if (slotEvents.length) {
                    html += `<td>${slotEvents.map(a => `
                        <div class="cal-event cal-event--${a.status_code}" data-cal-id="${a.appointment_id}">
                            <strong>${formatTime12(a.scheduled_timestamp)}</strong> ${escapeHtml(a.client_name || '')}
                            <div style="font-size:0.7rem;opacity:0.9;">${escapeHtml(a.service_name || '')}</div>
                        </div>
                    `).join('')}</td>`;
                } else {
                    html += `<td><button type="button" class="cal-slot-btn" data-new-date="${d}" data-new-hour="${hourStr}:00" title="Agendar cita a las ${label12}"></button></td>`;
                }
            });
            html += '</tr>';
        }
        tbody.innerHTML = html;

        tbody.querySelectorAll('.cal-event').forEach(el => {
            el.addEventListener('click', () => {
                const id = parseInt(el.dataset.calId, 10);
                selectedAppointmentId = id;
                const found = appointments.find(x => Number(x.appointment_id) === id);
                if (found) renderCalendarDetail(found);
            });
        });

        tbody.querySelectorAll('.cal-slot-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                openNewAppointmentModal(btn.dataset.newDate, btn.dataset.newHour);
            });
        });

        if (selectedAppointmentId) {
            const found = appointments.find(x => Number(x.appointment_id) === selectedAppointmentId);
            if (found) renderCalendarDetail(found);
        }
    }

    function renderCalendarDetail(a) {
        const panel = document.getElementById('calDetailPanel');
        const stInfo = STATUS_MAP[a.status_code] || { label: a.status_code, badge: 'badge--warning' };
        const total = Number(a.computed_total ?? a.final_price ?? 0);

        panel.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                <h3 style="margin:0;font-size:1rem;">Cita #${a.appointment_id}</h3>
                <span class="badge ${stInfo.badge}">${escapeHtml(stInfo.label)}</span>
            </div>
            <div style="font-size:0.86rem;line-height:1.55;margin-bottom:14px;">
                <div><strong>Paciente:</strong> ${escapeHtml(a.client_name || '')}</div>
                <div style="color:#64748B;">${escapeHtml(a.client_phone || '')}</div>
                <div><strong>Fecha:</strong> ${escapeHtml(a.scheduled_timestamp || '')}</div>
                <div><strong>Especialista:</strong> ${escapeHtml(a.professional_name || '')}</div>
                <div><strong>Servicios:</strong> ${(a.services && a.services.length) ? a.services.map(s => escapeHtml(s.name)).join(', ') : escapeHtml(a.service_name || '')}</div>
                <div><strong>Total actual:</strong> <strong style="color:#0F172A;">${formatCOP(total)}</strong></div>
            </div>
            <div class="action-group" style="flex-direction:column;">
                ${buildActionButtons(a)}
            </div>
        `;
        bindActionButtons(panel);
    }

    function bindActionButtons(container) {
        container.querySelectorAll('[data-action]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const action = btn.dataset.action;
                const id = parseInt(btn.dataset.id || '0', 10);
                if (action === 'check-in') await doStatusTransition(id, 'check-in', 'Llegada registrada en recepción.');
                else if (action === 'start-open') await startAndOpenWorkspace(id);
                else if (action === 'noshow') await doStatusTransition(id, 'noshow', 'Cita marcada como No Asistió.');
                else if (action === 'cancel') await doCancelAppointment(id);
                else if (action === 'workspace') await openConsultationWorkspace(id, 'tab-clinical');
                else if (action === 'complete-bill') await openConsultationWorkspace(id, 'tab-billing');
                else if (action === 'workspace-bill') await openConsultationWorkspace(id, 'tab-billing');
                else if (action === 'receipt') await openReceiptModal(parseInt(btn.dataset.invoice, 10));
            });
        });
    }

    async function doStatusTransition(id, endpoint, okMsg) {
        try {
            await api().patch(`/api/v1/booking/appointments/${id}/${endpoint}`, {});
            alerts().success(okMsg);
            await loadAppointments();
        } catch (err) {
            alerts().error(err.message || 'No se pudo actualizar el estado de la cita.');
        }
    }

    async function doCancelAppointment(id) {
        const reason = prompt('Motivo de cancelación (opcional):') ?? 'Cancelación desde Agenda y Recepción';
        try {
            await api().patch(`/api/v1/booking/appointments/${id}/cancel`, { reason });
            alerts().success('Cita cancelada.');
            await loadAppointments();
        } catch (err) {
            alerts().error(err.message || 'No se pudo cancelar la cita.');
        }
    }

    async function startAndOpenWorkspace(id) {
        try {
            await api().patch(`/api/v1/booking/appointments/${id}/start`, {});
            alerts().success('Atención iniciada en cabina.');
            await loadAppointments();
            await openConsultationWorkspace(id, 'tab-clinical');
        } catch (err) {
            alerts().error(err.message || 'No se pudo iniciar la atención.');
        }
    }

    // =========================================================================
    // MODAL: + NUEVA CITA (con rol CLIENT = 5)
    // =========================================================================
    async function openNewAppointmentModal(preDate = null, preHour = null) {
        let clients = [];
        try {
            const res = await api().get('/api/v1/admin/users?role=client');
            clients = Array.isArray(res.data) ? res.data : (res.data?.users || []);
        } catch (e) { console.error(e); }

        const defaultDate = preDate || selectedDate;
        const profOpts = professionals.map(p => {
            const pid = p.professional_profile_id || p.user_id || p.id;
            const pname = p.full_name || `${p.first_name || ''} ${p.last_name || ''}`.trim();
            return `<option value="${pid}">${escapeHtml(pname)}</option>`;
        }).join('');

        const serviceChecks = allServices.map(s => `
            <label class="new-appt-service-option" for="newSrv${s.service_id}">
                <span class="new-appt-service-option__info">
                    <input type="checkbox" id="newSrv${s.service_id}" class="new-srv-check" value="${s.service_id}" data-price="${s.base_price}" data-dur="${s.duration_minutes || 60}">
                    <span class="new-appt-service-option__name">
                        ${escapeHtml(s.name)}
                        <small class="new-appt-service-option__duration">${s.duration_minutes || 60} min</small>
                    </span>
                </span>
                <strong class="new-appt-service-option__price">${formatCOP(s.base_price)}</strong>
            </label>
        `).join('');

        const bodyHtml = `
            <form id="formNewAppointment" class="new-appointment-form">
                <div class="new-appt-client-field">
                    <div class="new-appt-client-heading">
                        <label for="newApptClient">Paciente / Cliente</label>
                        <button type="button" class="btn-xs btn-xs--cyan" id="btnToggleQuickClient" aria-expanded="false" aria-controls="quickClientBox">+ Nuevo paciente</button>
                    </div>
                    <label class="new-appt-field-label" for="searchClientInput">Buscar en pacientes</label>
                    <input type="search" id="searchClientInput" class="form-input" placeholder="Nombre o teléfono..." autocomplete="off" aria-describedby="clientSearchStatus">
                    <div id="clientSearchStatus" class="new-appt-search-status" role="status" aria-live="polite">${clients.length} ${clients.length === 1 ? 'paciente disponible' : 'pacientes disponibles'}.</div>
                    <label class="new-appt-field-label" for="newApptClient">Seleccionar paciente *</label>
                    <select id="newApptClient" class="form-input" required>
                        <option value="">-- Seleccione paciente --</option>
                        ${clients.map(c => `<option value="${c.user_id}">${escapeHtml((c.first_name || '') + ' ' + (c.last_name || ''))} · ${escapeHtml(c.auth_phone || c.phone_number || '')}</option>`).join('')}
                    </select>
                </div>

                <div id="quickClientBox" class="quick-client-box" hidden>
                    <div class="quick-client-box__header">
                        <strong class="quick-client-box__title">Registro rápido de paciente</strong>
                        <p class="quick-client-box__description">Ingresa nombre, apellido, teléfono y correo para crear la ficha sin habilitar el acceso a la PWA.</p>
                    </div>
                    <div class="quick-client-grid">
                        <div class="quick-client-field">
                            <label for="qcFirst">Nombre <span aria-hidden="true">*</span></label>
                            <input type="text" id="qcFirst" class="form-input" autocomplete="given-name" aria-required="true" disabled>
                        </div>
                        <div class="quick-client-field">
                            <label for="qcLast">Apellido <span aria-hidden="true">*</span></label>
                            <input type="text" id="qcLast" class="form-input" autocomplete="family-name" aria-required="true" disabled>
                        </div>
                        <div class="quick-client-field">
                            <label for="qcPhone">Teléfono / WhatsApp <span aria-hidden="true">*</span></label>
                            <input type="tel" id="qcPhone" class="form-input" autocomplete="tel" inputmode="tel" aria-required="true" disabled>
                        </div>
                        <div class="quick-client-field">
                            <label for="qcEmail">Correo electrónico <span aria-hidden="true">*</span></label>
                            <input type="email" id="qcEmail" class="form-input" autocomplete="email" inputmode="email" aria-required="true" disabled>
                        </div>
                    </div>
                    <div id="quickClientFeedback" class="quick-client-feedback" role="status" aria-live="polite" hidden></div>
                    <div class="quick-client-actions">
                        <button type="button" class="btn btn--primary" id="btnSaveQuickClient">Guardar y seleccionar paciente</button>
                    </div>
                </div>

                <fieldset class="new-appt-services">
                    <legend class="new-appt-section-label">Servicios <span>Selecciona uno o varios para la cita.</span></legend>
                    <div class="new-appt-services-list" role="group" aria-label="Servicios disponibles">
                        ${serviceChecks || '<div style="color:#64748B;">No hay servicios disponibles.</div>'}
                    </div>
                    <div id="newApptSummary" class="new-appt-summary" aria-live="polite">Total: $0 · Duración: 0 min</div>
                </fieldset>

                <div class="new-appt-schedule-grid">
                    <div>
                        <label class="new-appt-field-label" for="newApptProf">Especialista *</label>
                        <select id="newApptProf" class="form-input" required>${profOpts}</select>
                    </div>
                    <div>
                        <label class="new-appt-field-label" for="newApptDate">Fecha *</label>
                        <input type="date" id="newApptDate" class="form-input" value="${defaultDate}" required>
                    </div>
                    <div>
                        <label class="new-appt-field-label" for="newApptTime">Hora *</label>
                        <input type="time" id="newApptTime" class="form-input" value="${preHour || '09:00'}" required>
                    </div>
                </div>

                <div class="new-appt-actions">
                    <button type="button" class="btn btn--secondary" onclick="AdminApp.getModal().close()">Cancelar</button>
                    <button type="submit" class="btn btn--primary">Confirmar Cita</button>
                </div>
            </form>
        `;

        modal().open({ title: 'Registrar Nueva Cita', body: bodyHtml, size: 'md', fullscreenMobile: true });

        const clientSelect = document.getElementById('newApptClient');
        const clientSearchInput = document.getElementById('searchClientInput');
        const clientSearchStatus = document.getElementById('clientSearchStatus');
        const normalizeClientSearch = value => String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLocaleLowerCase('es')
            .trim();
        const filterClients = searchTerm => {
            const q = normalizeClientSearch(searchTerm);
            let visibleCount = 0;
            Array.from(clientSelect.options).forEach((opt, idx) => {
                if (idx === 0) {
                    opt.hidden = false;
                    return;
                }
                const matches = normalizeClientSearch(opt.textContent).includes(q);
                opt.hidden = !matches;
                if (matches) visibleCount += 1;
            });
            const resultLabel = visibleCount === 1
                ? (q ? 'paciente encontrado' : 'paciente disponible')
                : (q ? 'pacientes encontrados' : 'pacientes disponibles');
            clientSearchStatus.textContent = visibleCount
                ? `${visibleCount} ${resultLabel}.`
                : 'No se encontraron pacientes con ese criterio.';
        };
        clientSearchInput.addEventListener('input', () => filterClients(clientSearchInput.value));
        const requestedClientId = new URLSearchParams(window.location.search).get('client_id');
        if (requestedClientId && Array.from(clientSelect.options).some(option => option.value === requestedClientId)) {
            clientSelect.value = requestedClientId;
            clientSearchInput.value = clientSelect.selectedOptions[0].textContent.trim();
            filterClients(clientSearchInput.value);
        }

        document.getElementById('btnToggleQuickClient').addEventListener('click', () => {
            const box = document.getElementById('quickClientBox');
            const toggle = document.getElementById('btnToggleQuickClient');
            box.hidden = !box.hidden;
            box.querySelectorAll('input').forEach(input => {
                input.disabled = box.hidden;
            });
            toggle.setAttribute('aria-expanded', String(!box.hidden));
            toggle.textContent = box.hidden ? '+ Nuevo paciente' : 'Cerrar registro';
            if (!box.hidden) document.getElementById('qcFirst').focus();
        });

        const quickClientSaveButton = document.getElementById('btnSaveQuickClient');
        const setQuickClientFeedback = message => {
            const feedback = document.getElementById('quickClientFeedback');
            feedback.textContent = message;
            feedback.hidden = false;
        };
        quickClientSaveButton.addEventListener('click', async () => {
            const first = document.getElementById('qcFirst').value.trim();
            const last = document.getElementById('qcLast').value.trim();
            const phone = document.getElementById('qcPhone').value.trim();
            const emailInput = document.getElementById('qcEmail');
            const email = emailInput.value.trim();
            if (!first || !last || !phone || !email) {
                setQuickClientFeedback('Completa nombre, apellido, teléfono y correo para continuar.');
                document.getElementById(!first ? 'qcFirst' : !last ? 'qcLast' : !phone ? 'qcPhone' : 'qcEmail').focus();
                return;
            }
            if (!emailInput.checkValidity()) {
                setQuickClientFeedback('Revisa el formato del correo electrónico.');
                emailInput.focus();
                return;
            }
            document.getElementById('quickClientFeedback').hidden = true;
            quickClientSaveButton.disabled = true;
            quickClientSaveButton.textContent = 'Guardando paciente…';
            try {
                const res = await api().post('/api/v1/clinical/patients', {
                    first_name: first,
                    last_name: last,
                    auth_phone: phone,
                    email: email
                });
                const newUser = res.data;
                const uid = newUser?.client_profile_id;
                if (!uid) throw new Error('El servidor no devolvió el identificador del paciente.');
                const opt = document.createElement('option');
                opt.value = uid;
                opt.textContent = `${first} ${last} · ${phone}`;
                opt.selected = true;
                clientSelect.appendChild(opt);
                clientSearchInput.value = '';
                filterClients('');
                ['qcFirst', 'qcLast', 'qcPhone', 'qcEmail'].forEach(id => {
                    const input = document.getElementById(id);
                    input.value = '';
                    input.disabled = true;
                });
                document.getElementById('quickClientFeedback').hidden = true;
                document.getElementById('quickClientBox').hidden = true;
                document.getElementById('btnToggleQuickClient').setAttribute('aria-expanded', 'false');
                document.getElementById('btnToggleQuickClient').textContent = '+ Nuevo paciente';
                alerts().success('Paciente creado y seleccionado.');
            } catch (err) {
                setQuickClientFeedback(err.message || 'No se pudo registrar el paciente.');
            } finally {
                quickClientSaveButton.disabled = false;
                quickClientSaveButton.textContent = 'Guardar y seleccionar paciente';
            }
        });

        const updateSummary = () => {
            let total = 0, dur = 0;
            document.querySelectorAll('.new-srv-check:checked').forEach(chk => {
                total += Number(chk.dataset.price || 0);
                dur += Number(chk.dataset.dur || 0);
            });
            document.getElementById('newApptSummary').textContent = `Total: ${formatCOP(total)} · Duración: ${dur} min`;
        };
        document.querySelectorAll('.new-srv-check').forEach(chk => chk.addEventListener('change', updateSummary));

        document.getElementById('formNewAppointment').addEventListener('submit', async (e) => {
            e.preventDefault();
            const clientId = parseInt(clientSelect.value, 10);
            const profId = parseInt(document.getElementById('newApptProf').value, 10);
            const dateVal = document.getElementById('newApptDate').value;
            const timeVal = document.getElementById('newApptTime').value;
            const serviceIds = Array.from(document.querySelectorAll('.new-srv-check:checked')).map(c => parseInt(c.value, 10));

            if (!clientId || !profId || !serviceIds.length) {
                alerts().error('Selecciona paciente, especialista y al menos un servicio.');
                return;
            }

            try {
                await api().post('/api/v1/booking/appointments', {
                    client_profile_id: clientId,
                    professional_profile_id: profId,
                    branch_id: 1,
                    service_ids: serviceIds,
                    scheduled_timestamp: `${dateVal} ${timeVal}:00`,
                    source_channel: 'ADMIN_PANEL'
                });
                modal().close();
                alerts().success('Cita agendada exitosamente.');
                selectedDate = dateVal;
                await loadAppointments();
            } catch (err) {
                alerts().error(err.message || 'No se pudo crear la cita.');
            }
        });
    }

    // =========================================================================
    // WORKSPACE DE CONSULTA Y ATENCIÓN (4 PESTAÑAS)
    // =========================================================================
    async function openConsultationWorkspace(appointmentId, initialTab = 'tab-clinical') {
        try {
            const res = await api().get(`/api/v1/booking/appointments/${appointmentId}/consultation`);
            const data = res.data;
            renderWorkspaceModal(data, initialTab);
        } catch (err) {
            alerts().error(err.message || 'No se pudo cargar la ficha de atención.');
        }
    }

    function renderWorkspaceModal(data, activeTab = 'tab-clinical') {
        const appt = data.appointment;
        const ch = data.clinical_history || {};
        const patientProfile = data.patient_clinical_profile || {};
        const booked = (data.services || data.booked_services || []).filter(service => !service.status || service.status === 'ACTIVE');
        const extras = data.extra_services || [];
        const prods = data.products || [];
        const inv = data.invoice || null;
        const tax = data.tax_config || data.tax_settings || { applies_tax: false, default_tax_rate: 0, tax_included_in_price: true };
        const totals = data.totals || { grand_total: 0 };
        const showServiceFeedback = (message, type = 'success') => {
            const feedback = document.getElementById('wsServicesFeedback');
            if (!feedback) return;
            feedback.textContent = message;
            feedback.className = `ws-services-feedback ws-services-feedback--${type}`;
            feedback.hidden = false;
        };
        const showInlineFeedback = (elementId, message, type = 'success') => {
            const feedback = document.getElementById(elementId);
            if (!feedback) return;
            feedback.textContent = message;
            feedback.className = `ws-inline-feedback ws-inline-feedback--${type}`;
            feedback.hidden = false;
        };

        const canEdit = !['CANCELLED', 'NOSHOW'].includes(appt.status_code);
        const sortedServices = [...allServices].sort((a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'es'));
        const srvOptions = sortedServices.map(s => `<option value="${s.service_id}" data-price="${s.base_price}">${escapeHtml(s.name)} (${formatCOP(s.base_price)})</option>`).join('');
        const prodOptions = allProducts.map(p => {
            const pPrice = Number(p.unit_price ?? p.sale_price ?? 0);
            return `<option value="${p.product_id || p.id}" data-price="${pPrice}" data-stock="${p.current_stock}">${escapeHtml(p.name)} — Stock: ${p.current_stock} (${formatCOP(pPrice)})</option>`;
        }).join('');

        const html = `
            <div class="ws-header-banner">
                <div class="ws-header-meta">
                    <span>${escapeHtml(appt.client_phone || '')}</span>
                    <span>${escapeHtml(appt.scheduled_timestamp || '')}</span>
                    <span>Esp: ${escapeHtml(appt.professional_name || '')}</span>
                </div>
                <div class="ws-header-total">
                    <span class="ws-header-total__label">A pagar</span>
                    <strong class="ws-header-total__value" id="wsHeaderTotal">${formatCOP(totals.grand_total)}</strong>
                </div>
            </div>

            <div class="ws-tabs">
                <button type="button" class="ws-tab-btn ${activeTab === 'tab-clinical' ? 'ws-tab-btn--active' : ''}" data-ws-tab="tab-clinical">1. Historia Clínica & Alergias</button>
                <button type="button" class="ws-tab-btn ${activeTab === 'tab-services' ? 'ws-tab-btn--active' : ''}" data-ws-tab="tab-services">2. Servicios y Precios</button>
                <button type="button" class="ws-tab-btn ${activeTab === 'tab-products' ? 'ws-tab-btn--active' : ''}" data-ws-tab="tab-products">3. Productos Adicionales</button>
                <button type="button" class="ws-tab-btn ${activeTab === 'tab-billing' ? 'ws-tab-btn--active' : ''}" data-ws-tab="tab-billing">4. Cobro y Factura</button>
            </div>

            <!-- TAB 1: HISTORIA CLÍNICA -->
            <div id="tab-clinical" class="ws-panel ${activeTab === 'tab-clinical' ? 'ws-panel--active' : ''}">
                <div class="ws-alert-allergies">
                    <strong style="color:#991B1B;display:block;margin-bottom:8px;">⚠️ Antecedentes Permanentes del Paciente (Alergias e Intervenciones Previas)</strong>
                    <div class="ws-clinical-profile-grid">
                        <div>
                            <label class="ws-field-label" for="wsAllergies">Alergias conocidas</label>
                            <textarea id="wsAllergies" class="form-input" rows="3">${escapeHtml(patientProfile.medical_notes_allergies || appt.allergies || '')}</textarea>
                        </div>
                        <div>
                            <label class="ws-field-label" for="wsPrevInterventions">Intervenciones / Procedimientos previos</label>
                            <textarea id="wsPrevInterventions" class="form-input" rows="3">${escapeHtml(patientProfile.previous_interventions || appt.previous_interventions || '')}</textarea>
                        </div>
                    </div>
                    <div class="ws-clinical-profile-actions">
                        <div>
                            <label class="ws-field-label" for="wsContraindications">Contraindicaciones</label>
                            <input type="text" id="wsContraindications" class="form-input" placeholder="Notas médicas, tipo de piel o alertas..." value="${escapeHtml(patientProfile.contraindications_notes || appt.contraindications_notes || '')}">
                        </div>
                        <button type="button" class="btn btn--secondary" id="btnSavePatientProfile">Guardar Antecedentes</button>
                    </div>
                    <div id="wsClinicalFeedback" class="ws-inline-feedback" role="status" aria-live="polite" hidden></div>
                </div>

                <form id="formClinicalHistory" class="ws-box">
                    <strong style="display:block;margin-bottom:10px;">Registro Clínico de esta Sesión</strong>
                    <div class="ws-history-grid">
                        <div>
                            <label class="ws-field-label" for="chAnamnesis">Anamnesis / Motivo de consulta *</label>
                            <textarea id="chAnamnesis" class="form-input" rows="4" required>${escapeHtml(ch.anamnesis || '')}</textarea>
                        </div>
                        <div>
                            <label class="ws-field-label" for="chDiagnostico">Valoración / Diagnóstico estético</label>
                            <textarea id="chDiagnostico" class="form-input" rows="4">${escapeHtml(ch.diagnostico || '')}</textarea>
                        </div>
                        <div>
                            <label class="ws-field-label" for="chTratamiento">Plan / Técnica / Pigmentos usados</label>
                            <textarea id="chTratamiento" class="form-input" rows="4">${escapeHtml(ch.tratamiento_plan || '')}</textarea>
                        </div>
                        <div>
                            <label class="ws-field-label" for="chEvolucion">Observaciones y cuidados posteriores</label>
                            <textarea id="chEvolucion" class="form-input" rows="4">${escapeHtml(ch.observaciones_evolucion || '')}</textarea>
                        </div>
                    </div>
                    <div class="ws-form-actions">
                        <button type="submit" class="btn btn--primary">Guardar Historia Clínica</button>
                    </div>
                    <div id="wsHistoryFeedback" class="ws-inline-feedback" role="status" aria-live="polite" hidden></div>
                </form>

                <div class="ws-box">
                    <div class="ws-photo-heading">
                        <strong>📸 Fotos Antes / Después de la Sesión</strong>
                    </div>
                    <label class="ws-field-label" for="wsPhotoFile">Seleccionar fotografía</label>
                    <div class="ws-photo-upload">
                        <input type="file" id="wsPhotoFile" class="ws-photo-input" accept="image/*" aria-describedby="wsPhotoHint">
                        <button type="button" class="btn btn--secondary" id="btnUploadWsPhoto">Subir foto</button>
                    </div>
                    <p class="ws-field-hint" id="wsPhotoHint">Elige una imagen desde tu dispositivo. Puedes añadir varias fotos, una por vez.</p>
                    <div id="wsPhotoFeedback" class="ws-inline-feedback" role="status" aria-live="polite" hidden></div>
                    <div class="ws-media-grid" id="wsMediaGrid">Cargando fotos...</div>
                </div>
            </div>

            <!-- TAB 2: SERVICIOS Y PRECIOS -->
            <div id="tab-services" class="ws-panel ${activeTab === 'tab-services' ? 'ws-panel--active' : ''}">
                <div class="ws-box">
                    <strong style="display:block;margin-bottom:8px;">Servicios Agendados (Puedes cambiar el servicio o ajustar su valor según valoración)</strong>
                    ${booked.map(b => `
                        <div class="ws-list-row" data-asv-id="${b.appointment_service_id}">
                            <div style="flex:1;min-width:210px;">
                                <label class="ws-field-label" for="asvService-${b.appointment_service_id}">Servicio realizado</label>
                                <select id="asvService-${b.appointment_service_id}" class="form-input asv-service-select">
                                    ${allServices.map(s => `<option value="${s.service_id}" ${Number(s.service_id) === Number(b.service_id) ? 'selected' : ''}>${escapeHtml(s.name)} (Base: ${formatCOP(s.base_price)})</option>`).join('')}
                                </select>
                            </div>
                            <div style="width:140px;">
                                <label class="ws-field-label" for="asvPrice-${b.appointment_service_id}">Valor final ($ COP)</label>
                                <input type="number" id="asvPrice-${b.appointment_service_id}" step="1000" min="0" class="form-input asv-price-input" value="${Number(b.agreed_price ?? b.effective_price ?? b.base_price_at_booking ?? 0)}">
                            </div>
                            <div style="flex:1;min-width:160px;">
                                <label class="ws-field-label" for="asvReason-${b.appointment_service_id}">Motivo ajuste / cambio</label>
                                <input type="text" id="asvReason-${b.appointment_service_id}" class="form-input asv-reason-input" value="${escapeHtml(b.price_adjustment_reason || '')}" placeholder="Ej: Cejas mixtas / dificultad">
                            </div>
                            ${canEdit ? `
                                <div class="ws-service-actions">
                                    <button type="button" class="btn btn--primary btn--sm btn-save-booked-srv">Actualizar</button>
                                    <button type="button" class="btn-xs ws-remove-button btn-remove-booked-srv">Quitar</button>
                                </div>
                            ` : ''}
                        </div>
                    `).join('') || '<div style="color:#64748B;">Sin servicios base.</div>'}
                </div>

                <div class="ws-box">
                    <strong style="display:block;margin-bottom:8px;">Servicios Adicionales Agregados en Cabina</strong>
                    <div id="wsServicesFeedback" class="ws-services-feedback" role="status" aria-live="polite" hidden></div>
                    ${extras.map(ex => `
                        <div class="ws-list-row">
                            <div>
                                <strong>${escapeHtml(ex.service_name)}</strong>
                                <div style="font-size:0.78rem;color:#64748B;">${escapeHtml(ex.notes || '')}</div>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <strong>${formatCOP(ex.line_total ?? ex.unit_price ?? ex.agreed_price ?? 0)}</strong>
                                ${canEdit ? `<button type="button" class="btn-xs ws-remove-button btn-del-extra" data-extra-id="${ex.appointment_service_extra_id || ex.extra_id}">Quitar</button>` : ''}
                            </div>
                        </div>
                    `).join('') || '<div style="color:#64748B;margin-bottom:10px;">Ningún servicio adicional agregado.</div>'}

                    ${canEdit ? `
                        <div class="ws-add-service-form">
                            <div class="ws-add-service-form__search">
                                <label class="ws-field-label" for="searchExtraSrv">Buscar en los servicios</label>
                                <input type="search" id="searchExtraSrv" class="form-input" placeholder="Escribe el nombre o la categoría...">
                                <div id="extraSrvSearchStatus" class="ws-field-hint" role="status" aria-live="polite">${sortedServices.length} servicios disponibles.</div>
                            </div>
                            <div class="ws-add-service-form__select">
                                <label class="ws-field-label" for="addExtraSrvSelect">Servicio</label>
                                <select id="addExtraSrvSelect" class="form-input"><option value="">-- Seleccionar servicio --</option>${srvOptions}</select>
                            </div>
                            <div>
                                <label class="ws-field-label" for="addExtraSrvPrice">Valor ($ COP)</label>
                                <input type="number" id="addExtraSrvPrice" class="form-input" min="0" step="1000" placeholder="Precio">
                            </div>
                            <div class="ws-add-service-form__notes">
                                <label class="ws-field-label" for="addExtraSrvNotes">Nota</label>
                                <input type="text" id="addExtraSrvNotes" class="form-input" placeholder="Ej: Micropigmentación labios">
                            </div>
                            <button type="button" class="btn btn--primary btn--sm" id="btnAddExtraService">+ Agregar</button>
                        </div>
                    ` : ''}
                </div>
            </div>

            <!-- TAB 3: PRODUCTOS ADICIONALES -->
            <div id="tab-products" class="ws-panel ${activeTab === 'tab-products' ? 'ws-panel--active' : ''}">
                <div class="ws-box">
                    <strong style="display:block;margin-bottom:8px;">Productos Estéticos / Home-Care Adjuntados a la Consulta</strong>
                    ${prods.map(pr => `
                        <div class="ws-list-row">
                            <div>
                                <strong>${escapeHtml(pr.product_name)}</strong>
                                <div style="font-size:0.78rem;color:#64748B;">Cant: ${pr.quantity ?? pr.quantity_used ?? 1} × ${formatCOP(pr.unit_price ?? pr.unit_price_at_consumption ?? 0)} ${pr.notes ? '· ' + escapeHtml(pr.notes) : ''}</div>
                            </div>
                            <div style="display:flex;align-items:center;gap:10px;">
                                <strong>${formatCOP(pr.line_total)}</strong>
                                ${canEdit ? `<button type="button" class="btn-xs btn-xs--red btn-del-prod" data-prod-row-id="${pr.appointment_product_id}">Quitar</button>` : ''}
                            </div>
                        </div>
                    `).join('') || '<div style="color:#64748B;margin-bottom:10px;">No se han agregado productos adicionales.</div>'}

                    ${canEdit ? `
                        <div class="ws-add-product-form">
                            <div class="ws-add-product-form__select">
                                <label class="ws-field-label" for="addProdSelect">Producto del inventario</label>
                                <select id="addProdSelect" class="form-input"><option value="">-- Seleccionar producto --</option>${prodOptions}</select>
                            </div>
                            <div>
                                <label class="ws-field-label" for="addProdQty">Cantidad</label>
                                <input type="number" id="addProdQty" class="form-input" value="1" min="1" step="1">
                            </div>
                            <div>
                                <label class="ws-field-label" for="addProdPrice">Precio unitario</label>
                                <input type="number" id="addProdPrice" class="form-input" min="0" step="500">
                            </div>
                            <button type="button" class="btn btn--primary btn--sm" id="btnAddProdToAppt">+ Adjuntar</button>
                        </div>
                    ` : ''}
                </div>
            </div>

            <!-- TAB 4: COBRO Y FACTURA -->
            <div id="tab-billing" class="ws-panel ${activeTab === 'tab-billing' ? 'ws-panel--active' : ''}">
                <div class="ws-box">
                    <div class="ws-billing-summary">
                        <div>
                            <div>Servicios base: <strong>${formatCOP(totals.services_subtotal ?? totals.booked_services ?? 0)}</strong></div>
                            <div>Servicios extra: <strong>${formatCOP(totals.extras_subtotal ?? totals.extra_services ?? 0)}</strong></div>
                            <div>Productos adicionales: <strong>${formatCOP(totals.products_subtotal ?? totals.products ?? 0)}</strong></div>
                        </div>
                        <div class="ws-billing-total">
                            <div style="font-size:0.82rem;color:#64748B;">
                                IVA configurado: ${tax.applies_tax ? `${tax.default_tax_rate}% (${tax.tax_included_in_price ? 'Incluido en precio' : 'Adicional al subtotal'})` : 'No aplica (0%)'}
                            </div>
                            <div style="font-size:1.35rem;font-weight:800;color:#0F172A;margin-top:4px;">Total: ${formatCOP(totals.grand_total)}</div>
                        </div>
                    </div>
                </div>

                ${inv ? `
                    <div class="ws-box" style="background:#ECFDF5;border-color:#A7F3D0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                            <div>
                                <strong>Factura ${escapeHtml(inv.invoice_number)}</strong> · Estado: <span class="badge ${inv.billing_status === 'PAID' ? 'badge--success' : 'badge--warning'}">${escapeHtml(inv.billing_status)}</span>
                                <div style="font-size:0.84rem;">Total facturado: <strong>${formatCOP(inv.grand_total)}</strong></div>
                            </div>
                            <div style="display:flex;gap:8px;">
                                <button type="button" class="btn btn--secondary btn--sm" id="btnOpenWsReceipt">🧾 Ver / Imprimir Recibo</button>
                                ${inv.billing_status !== 'PAID' ? `<button type="button" class="btn btn--primary btn--sm" id="btnPayExistingInv">💳 Registrar Pago Ahora</button>` : ''}
                            </div>
                        </div>
                    </div>
                ` : `
                    <div class="ws-box">
                        <div class="ws-billing-payment-form">
                            <div>
                                <label class="ws-field-label" for="billMethod">Método de pago</label>
                                <select id="billMethod" class="form-input">
                                    <option value="CASH">Efectivo</option>
                                    <option value="TRANSFER">Transferencia Bancaria</option>
                                    <option value="NEQUI">Nequi</option>
                                    <option value="DAVIPLATA">Daviplata</option>
                                    <option value="DEBIT_CARD">Tarjeta Débito</option>
                                    <option value="CREDIT_CARD">Tarjeta Crédito</option>
                                </select>
                            </div>
                            <div>
                                <label class="ws-field-label" for="billDiscount">Descuento ($ COP)</label>
                                <input type="number" id="billDiscount" class="form-input" value="0" min="0" step="1000">
                            </div>
                            <div>
                                <label class="ws-field-label" for="billRef">Referencia / Notas</label>
                                <input type="text" id="billRef" class="form-input" placeholder="Comprobante o nota">
                            </div>
                        </div>
                        <div class="ws-billing-actions">
                            <button type="button" class="btn btn--secondary" id="btnGenerateDeferred">Guardar Factura Pendiente</button>
                            <button type="button" class="btn btn--primary" id="btnFinalizeAndPay">Finalizar Cita y Cobrar Ahora</button>
                        </div>
                    </div>
                `}
            </div>
        `;

        modal().open({
            title: `${appt.client_name} · Cita #${appt.appointment_id}`,
            body: html,
            size: 'xl',
            fullscreenMobile: true
        });

        // Tabs switcher
        document.querySelectorAll('[data-ws-tab]').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('[data-ws-tab]').forEach(b => b.classList.remove('ws-tab-btn--active'));
                document.querySelectorAll('.ws-panel').forEach(p => p.classList.remove('ws-panel--active'));
                btn.classList.add('ws-tab-btn--active');
                document.getElementById(btn.dataset.wsTab).classList.add('ws-panel--active');
            });
        });

        // Guardar alergias / intervenciones previas del paciente
        document.getElementById('btnSavePatientProfile').addEventListener('click', async () => {
            try {
                await api().put(`/api/v1/clinical/patients/${appt.client_profile_id}`, {
                    medical_notes_allergies: document.getElementById('wsAllergies').value,
                    previous_interventions: document.getElementById('wsPrevInterventions').value,
                    contraindications_notes: document.getElementById('wsContraindications').value
                });
                showInlineFeedback('wsClinicalFeedback', 'Antecedentes del paciente actualizados.');
            } catch (err) {
                showInlineFeedback('wsClinicalFeedback', err.message || 'Error guardando antecedentes.', 'error');
            }
        });

        // Guardar Historia Clínica de la cita
        document.getElementById('formClinicalHistory').addEventListener('submit', async (e) => {
            e.preventDefault();
            const payload = {
                appointment_id: appt.appointment_id,
                anamnesis: document.getElementById('chAnamnesis').value.trim(),
                diagnostico: document.getElementById('chDiagnostico').value.trim(),
                tratamiento_plan: document.getElementById('chTratamiento').value.trim(),
                observaciones_evolucion: document.getElementById('chEvolucion').value.trim()
            };
            try {
                if (ch.clinical_history_id) {
                    await api().put(`/api/v1/clinical/history/${ch.clinical_history_id}`, payload);
                } else {
                    await api().post('/api/v1/clinical/history', payload);
                }
                await openConsultationWorkspace(appt.appointment_id, 'tab-clinical');
                showInlineFeedback('wsHistoryFeedback', 'Historia clínica guardada.');
            } catch (err) {
                showInlineFeedback('wsHistoryFeedback', err.message || 'No se pudo guardar la historia clínica.', 'error');
            }
        });

        // Fotos clínicas
        loadWorkspacePhotos(appt.appointment_id);
        const fileInput = document.getElementById('wsPhotoFile');
        const uploadButton = document.getElementById('btnUploadWsPhoto');
        const defaultPhotoHint = 'Elige una imagen desde tu dispositivo. Puedes añadir varias fotos, una por vez.';
        fileInput.addEventListener('change', () => {
            const selectedFile = fileInput.files?.[0];
            document.getElementById('wsPhotoHint').textContent = selectedFile
                ? `Seleccionada: ${selectedFile.name}`
                : defaultPhotoHint;
        });
        uploadButton.addEventListener('click', async () => {
            if (!fileInput.files || !fileInput.files[0]) {
                showInlineFeedback('wsPhotoFeedback', 'Selecciona una fotografía antes de subirla.', 'error');
                return;
            }
            const fd = new FormData();
            fd.append('file', fileInput.files[0]);
            fd.append('title', 'Evidencia Clínica Cita #' + appt.appointment_id);
            uploadButton.disabled = true;
            showInlineFeedback('wsPhotoFeedback', 'Subiendo fotografía…');
            try {
                const token = localStorage.getItem('auth_token') || '';
                const resp = await fetch(`${APP_BASE}/api/v1/admin/media/APPOINTMENT/${appt.appointment_id}`, {
                    method: 'POST',
                    headers: { 'Authorization': 'Bearer ' + token },
                    body: fd
                });
                const json = await resp.json();
                if (!resp.ok || !json.success) throw new Error(json.detail || json.message || 'Error al subir foto');
                await loadWorkspacePhotos(appt.appointment_id);
                fileInput.value = '';
                document.getElementById('wsPhotoHint').textContent = defaultPhotoHint;
                showInlineFeedback('wsPhotoFeedback', 'Fotografía clínica cargada.');
            } catch (err) {
                showInlineFeedback('wsPhotoFeedback', err.message || 'No se pudo subir la fotografía.', 'error');
            } finally {
                uploadButton.disabled = false;
            }
        });

        // Modificar / reemplazar servicio agendado o su precio
        document.querySelectorAll('.btn-save-booked-srv').forEach(btn => {
            btn.addEventListener('click', async () => {
                const row = btn.closest('[data-asv-id]');
                const asvId = row.dataset.asvId;
                const newSrvId = parseInt(row.querySelector('.asv-service-select').value, 10);
                const newPrice = parseFloat(row.querySelector('.asv-price-input').value || '0');
                const reason = row.querySelector('.asv-reason-input').value.trim();
                try {
                    await api().patch(`/api/v1/booking/appointments/${appt.appointment_id}/services/${asvId}`, {
                        new_service_id: newSrvId,
                        agreed_price: newPrice,
                        price_adjustment_reason: reason
                    });
                    alerts().success('Servicio y valor actualizados.');
                    await loadAppointments();
                    await openConsultationWorkspace(appt.appointment_id, 'tab-services');
                } catch (err) { alerts().error(err.message || 'No se pudo actualizar el servicio.'); }
            });
        });

        document.querySelectorAll('.btn-remove-booked-srv').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!window.confirm('¿Quitar este servicio de la cita?')) return;
                const row = btn.closest('[data-asv-id]');
                const asvId = row.dataset.asvId;
                try {
                    await api().patch(`/api/v1/booking/appointments/${appt.appointment_id}/services/${asvId}`, {
                        action: 'cancel',
                        price_adjustment_reason: 'Retirado desde la ficha de atención'
                    });
                    await loadAppointments();
                    await openConsultationWorkspace(appt.appointment_id, 'tab-services');
                    showServiceFeedback('Servicio retirado de la cita.');
                } catch (err) {
                    showServiceFeedback(err.message || 'No se pudo quitar el servicio.', 'error');
                }
            });
        });

        // Agregar servicio adicional
        const extraSel = document.getElementById('addExtraSrvSelect');
        if (extraSel) {
            const extraServiceSearch = document.getElementById('searchExtraSrv');
            const extraServiceSearchStatus = document.getElementById('extraSrvSearchStatus');
            const normalizeServiceSearch = value => String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLocaleLowerCase('es')
                .trim();

            extraServiceSearch.addEventListener('input', () => {
                const query = normalizeServiceSearch(extraServiceSearch.value);
                const selectedId = extraSel.value;
                const matches = sortedServices.filter(service => {
                    const searchableText = normalizeServiceSearch(`${service.name || ''} ${service.category_name || ''}`);
                    return searchableText.includes(query);
                });
                extraSel.innerHTML = `<option value="">-- Seleccionar servicio --</option>${matches.map(service =>
                    `<option value="${service.service_id}" data-price="${service.base_price}">${escapeHtml(service.name)} (${formatCOP(service.base_price)})</option>`
                ).join('')}`;
                const selectionStillMatches = matches.some(service => String(service.service_id) === selectedId);
                extraSel.value = selectionStillMatches ? selectedId : '';
                if (!selectionStillMatches && selectedId) {
                    document.getElementById('addExtraSrvPrice').value = '';
                }
                extraServiceSearchStatus.textContent = matches.length
                    ? `${matches.length} ${matches.length === 1 ? 'servicio encontrado' : 'servicios encontrados'}.`
                    : 'No se encontraron servicios con ese criterio.';
            });

            extraSel.addEventListener('change', () => {
                const opt = extraSel.selectedOptions[0];
                if (opt && opt.dataset.price) {
                    document.getElementById('addExtraSrvPrice').value = opt.dataset.price;
                }
            });
            document.getElementById('btnAddExtraService').addEventListener('click', async () => {
                const sid = parseInt(extraSel.value || '0', 10);
                const price = parseFloat(document.getElementById('addExtraSrvPrice').value || '0');
                const notes = document.getElementById('addExtraSrvNotes').value.trim();
                if (!sid) {
                    showServiceFeedback('Selecciona un servicio para continuar.', 'error');
                    return;
                }
                try {
                    await api().post(`/api/v1/booking/appointments/${appt.appointment_id}/services`, {
                        service_id: sid,
                        agreed_price: price,
                        notes: notes
                    });
                    await loadAppointments();
                    await openConsultationWorkspace(appt.appointment_id, 'tab-services');
                    showServiceFeedback('Servicio adicional agregado correctamente.');
                } catch (err) {
                    showServiceFeedback(err.message || 'No se pudo agregar el servicio.', 'error');
                }
            });
        }

        document.querySelectorAll('.btn-del-extra').forEach(btn => {
            btn.addEventListener('click', async () => {
                try {
                    await api().delete(`/api/v1/booking/appointments/${appt.appointment_id}/services-extra/${btn.dataset.extraId}`);
                    await loadAppointments();
                    await openConsultationWorkspace(appt.appointment_id, 'tab-services');
                    showServiceFeedback('Servicio adicional retirado de la cita.');
                } catch (err) {
                    showServiceFeedback(err.message || 'No se pudo quitar el servicio adicional.', 'error');
                }
            });
        });

        // Productos adicionales
        const prodSel = document.getElementById('addProdSelect');
        if (prodSel) {
            prodSel.addEventListener('change', () => {
                const opt = prodSel.selectedOptions[0];
                if (opt && opt.dataset.price) {
                    document.getElementById('addProdPrice').value = opt.dataset.price;
                }
            });
            document.getElementById('btnAddProdToAppt').addEventListener('click', async () => {
                const pid = parseInt(prodSel.value || '0', 10);
                const qty = parseFloat(document.getElementById('addProdQty').value || '1');
                const price = parseFloat(document.getElementById('addProdPrice').value || '0');
                if (!pid) { alerts().error('Selecciona un producto.'); return; }
                try {
                    await api().post(`/api/v1/booking/appointments/${appt.appointment_id}/products`, {
                        product_id: pid,
                        quantity: qty,
                        agreed_price: price
                    });
                    alerts().success('Producto adjuntado y descontado de inventario.');
                    await loadProducts();
                    await loadAppointments();
                    await openConsultationWorkspace(appt.appointment_id, 'tab-products');
                } catch (err) { alerts().error(err.message || 'No se pudo adjuntar el producto.'); }
            });
        }

        document.querySelectorAll('.btn-del-prod').forEach(btn => {
            btn.addEventListener('click', async () => {
                try {
                    await api().delete(`/api/v1/booking/appointments/${appt.appointment_id}/products/${btn.dataset.prodRowId}`);
                    alerts().success('Producto retirado y stock restaurado.');
                    await loadProducts();
                    await loadAppointments();
                    await openConsultationWorkspace(appt.appointment_id, 'tab-products');
                } catch (err) { alerts().error(err.message); }
            });
        });

        // Facturación desde Workspace
        const finalizeAndInvoice = async (deferPayment) => {
            try {
                if (['PENDING', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS'].includes(appt.status_code)) {
                    await api().patch(`/api/v1/booking/appointments/${appt.appointment_id}/complete`, {});
                }
                const method = document.getElementById('billMethod').value;
                const discount = parseFloat(document.getElementById('billDiscount').value || '0');
                const ref = document.getElementById('billRef').value.trim();

                const invRes = await api().post('/api/v1/billing/invoices/from-appointment', {
                    appointment_id: appt.appointment_id,
                    payment_method: method,
                    gateway_ref: ref || null,
                    discount_amount: discount,
                    defer_payment: deferPayment
                });
                alerts().success(deferPayment ? 'Factura generada como pendiente de cobro.' : 'Cita finalizada y cobro registrado en ingresos.');
                await loadAppointments();
                const invId = invRes.data?.invoice_id;
                if (invId) {
                    await openReceiptModal(invId);
                } else {
                    await openConsultationWorkspace(appt.appointment_id, 'tab-billing');
                }
            } catch (err) { alerts().error(err.message || 'No se pudo generar la factura.'); }
        };

        document.getElementById('btnFinalizeAndPay')?.addEventListener('click', () => finalizeAndInvoice(false));
        document.getElementById('btnGenerateDeferred')?.addEventListener('click', () => finalizeAndInvoice(true));
        document.getElementById('btnOpenWsReceipt')?.addEventListener('click', () => openReceiptModal(inv.invoice_id));
        document.getElementById('btnPayExistingInv')?.addEventListener('click', async () => {
            const method = prompt('Método de pago (CASH, TRANSFER, NEQUI, DAVIPLATA, DEBIT_CARD, CREDIT_CARD):', 'CASH');
            if (!method) return;
            try {
                await api().post(`/api/v1/billing/invoices/${inv.invoice_id}/pay`, { payment_method: method.toUpperCase() });
                alerts().success('Pago registrado exitosamente.');
                await loadAppointments();
                await openReceiptModal(inv.invoice_id);
            } catch (err) { alerts().error(err.message); }
        });
    }

    async function loadWorkspacePhotos(appointmentId) {
        const grid = document.getElementById('wsMediaGrid');
        if (!grid) return;
        try {
            const res = await api().get(`/api/v1/admin/media/APPOINTMENT/${appointmentId}`);
            const list = Array.isArray(res.data) ? res.data : (res.data?.items || []);
            if (!list.length) {
                grid.innerHTML = '<div style="font-size:0.8rem;color:#64748B;">Sin fotos clínicas cargadas aún.</div>';
                return;
            }
            grid.innerHTML = list.map(m => `
                <div class="ws-media-item">
                    <a href="${escapeHtml(m.url || m.file_path)}" target="_blank">
                        <img src="${escapeHtml(m.url || m.file_path)}" alt="Evidencia clínica">
                    </a>
                </div>
            `).join('');
        } catch (e) {
            grid.innerHTML = '<div style="font-size:0.8rem;color:#64748B;">No fue posible cargar las fotos.</div>';
        }
    }

    async function openReceiptModal(invoiceId) {
        try {
            const res = await api().get(`/api/v1/billing/invoices/${invoiceId}/receipt`);
            const d = res.data;
            const inv = d.invoice;
            const br = d.branch;
            const cl = d.client;
            const items = d.items || [];

            const html = `
                <div id="printableReceipt" style="font-family:monospace;background:#FFF;padding:18px;border:1px dashed #CBD5E1;border-radius:10px;">
                    <div style="text-align:center;margin-bottom:12px;">
                        <strong style="font-size:1.1rem;">${escapeHtml(br.name)}</strong><br>
                        <small>${escapeHtml(br.address || '')} ${br.phone ? '· Tel: ' + escapeHtml(br.phone) : ''}</small><br>
                        ${br.tax_id ? `<small>NIT/RUT: ${escapeHtml(br.tax_id)}</small><br>` : ''}
                        <div style="margin-top:6px;font-weight:700;">RECIBO ${escapeHtml(inv.invoice_number)}</div>
                        <small>Fecha: ${escapeHtml(inv.issued_at)} · Estado: ${escapeHtml(inv.billing_status)}</small>
                    </div>
                    <hr style="border:none;border-top:1px dashed #CBD5E1;margin:8px 0;">
                    <div style="font-size:0.84rem;margin-bottom:8px;">
                        <strong>Cliente:</strong> ${escapeHtml(cl.name)} ${cl.phone ? '(' + escapeHtml(cl.phone) + ')' : ''}
                    </div>
                    <table style="width:100%;font-size:0.82rem;border-collapse:collapse;">
                        <thead>
                            <tr style="border-bottom:1px solid #E2E8F0;">
                                <th style="text-align:left;padding:4px 0;">Concepto</th>
                                <th style="text-align:right;padding:4px 0;">Cant</th>
                                <th style="text-align:right;padding:4px 0;">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${items.map(it => `
                                <tr>
                                    <td style="padding:4px 0;">${escapeHtml(it.description)}</td>
                                    <td style="text-align:right;">${it.quantity}</td>
                                    <td style="text-align:right;">${formatCOP(it.line_total)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    <hr style="border:none;border-top:1px dashed #CBD5E1;margin:8px 0;">
                    <div style="text-align:right;font-size:0.86rem;line-height:1.6;">
                        <div>Subtotal: ${formatCOP(inv.subtotal_amount)}</div>
                        ${inv.discount_amount > 0 ? `<div>Descuento: -${formatCOP(inv.discount_amount)}</div>` : ''}
                        <div>IVA (${inv.tax_rate}% ${inv.tax_mode === 'INCLUDED' ? 'incl.' : ''}): ${formatCOP(inv.tax_amount)}</div>
                        <div style="font-size:1.08rem;font-weight:800;">TOTAL: ${formatCOP(inv.grand_total)}</div>
                    </div>
                    <div style="text-align:center;margin-top:12px;font-size:0.78rem;color:#64748B;">
                        ${escapeHtml(br.receipt_footer || '')}
                    </div>
                </div>
                <div style="display:flex;align-items:flex-end;justify-content:flex-end;gap:8px;margin-top:14px;flex-wrap:wrap;">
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
        } catch (err) {
            alerts().error(err.message || 'No se pudo cargar el recibo.');
        }
    }

    if (window.AdminApp) init();
    else window.addEventListener('admin-app-ready', init);
})();
</script>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layouts/admin-layout.php';
