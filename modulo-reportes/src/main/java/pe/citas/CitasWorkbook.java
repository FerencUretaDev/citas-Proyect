package pe.citas;

import com.google.common.collect.ImmutableList;
import org.apache.poi.ss.usermodel.*;
import org.apache.poi.ss.util.CellRangeAddress;
import org.apache.poi.xssf.streaming.SXSSFWorkbook;

import java.math.BigDecimal;
import java.time.LocalDate;
import java.time.LocalTime;
import java.time.ZonedDateTime;
import java.time.format.DateTimeFormatter;
import java.util.LinkedHashMap;
import java.util.Locale;
import java.util.Map;

/** Presentación del reporte. No consulta la BD ni modifica los filtros. */
final class CitasWorkbook {
    static final ImmutableList<String> HEADERS = ImmutableList.of(
            "Código de cita", "Fecha", "Hora", "Paciente", "DNI", "Doctor",
            "Especialidad", "Modalidad", "Estado", "Estado financiero",
            "Importe del pago", "Moneda", "Ambiente del pago");
    record Entry(int id, LocalDate date, LocalTime time, String patient, String dni,
                 String doctor, String specialty, String modality, String state,
                 String paymentState, BigDecimal amount, String currency, String environment) {}

    private final Sheet detail;
    private final Sheet summary;
    private final CellStyle heading, title, plain, alternate, date, dateAlt,
            time, timeAlt, money, moneyAlt;
    private final Map<String, CellStyle> stateStyles = new LinkedHashMap<>();
    private final Map<String, Integer> counts = new LinkedHashMap<>();
    private final int[] widths = {18, 14, 11, 24, 13, 24, 24, 15, 16, 21, 19, 11, 22};
    private final String generated;
    private int count;
    private boolean finished;

    CitasWorkbook(SXSSFWorkbook wb, ZonedDateTime generatedAt) {
        generated = generatedAt.format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm:ss", Locale.ROOT)) + " (Lima)";
        detail = wb.createSheet("Citas");
        summary = wb.createSheet("Resumen");
        heading = style(wb, IndexedColors.DARK_BLUE, IndexedColors.WHITE, true, null);
        title = style(wb, IndexedColors.DARK_BLUE, IndexedColors.WHITE, true, null);
        Font titleFont = wb.createFont();
        titleFont.setBold(true); titleFont.setColor(IndexedColors.WHITE.getIndex());
        titleFont.setFontHeightInPoints((short) 16); title.setFont(titleFont);
        plain = style(wb, null, IndexedColors.BLACK, false, null);
        alternate = style(wb, IndexedColors.GREY_25_PERCENT, IndexedColors.BLACK, false, null);
        date = style(wb, null, IndexedColors.BLACK, false, "dd/mm/yyyy");
        dateAlt = style(wb, IndexedColors.GREY_25_PERCENT, IndexedColors.BLACK, false, "dd/mm/yyyy");
        time = style(wb, null, IndexedColors.BLACK, false, "hh:mm:ss");
        timeAlt = style(wb, IndexedColors.GREY_25_PERCENT, IndexedColors.BLACK, false, "hh:mm:ss");
        money = style(wb, null, IndexedColors.BLACK, false, "#,##0.00");
        moneyAlt = style(wb, IndexedColors.GREY_25_PERCENT, IndexedColors.BLACK, false, "#,##0.00");
        for (String state : ImmutableList.of("pendiente", "confirmada", "atendida", "cancelada", "otro")) counts.put(state, 0);
        stateStyles.put("pendiente", style(wb, IndexedColors.LIGHT_YELLOW, IndexedColors.BLACK, true, null));
        stateStyles.put("confirmada", style(wb, IndexedColors.LIGHT_GREEN, IndexedColors.DARK_GREEN, true, null));
        stateStyles.put("atendida", style(wb, IndexedColors.LIGHT_CORNFLOWER_BLUE, IndexedColors.DARK_BLUE, true, null));
        stateStyles.put("cancelada", style(wb, IndexedColors.ROSE, IndexedColors.DARK_RED, true, null));
        detail.setDisplayGridlines(false);
        detail.createFreezePane(1, 1);
        detail.getHeader().setCenter("SISTEMA DE CITAS MÉDICAS | Reporte administrativo");
        detail.getFooter().setLeft("Confidencial - uso administrativo");
        detail.getFooter().setRight("Página &P de &N");
        detail.setRepeatingRows(CellRangeAddress.valueOf("1:1"));
        Row header = detail.createRow(0);
        header.setHeightInPoints(28);
        for (int i = 0; i < HEADERS.size(); i++) text(header, i, HEADERS.get(i), heading);
    }

    private static CellStyle style(Workbook wb, IndexedColors fill, IndexedColors ink,
                                   boolean bold, String format) {
        CellStyle s = wb.createCellStyle();
        Font font = wb.createFont(); font.setColor(ink.getIndex()); font.setBold(bold);
        s.setFont(font); s.setVerticalAlignment(VerticalAlignment.CENTER); s.setWrapText(true);
        if (fill != null) { s.setFillForegroundColor(fill.getIndex()); s.setFillPattern(FillPatternType.SOLID_FOREGROUND); }
        if (format != null) s.setDataFormat(wb.createDataFormat().getFormat(format));
        return s;
    }

    private static Cell text(Row row, int index, String value, CellStyle style) {
        Cell cell = row.createCell(index); cell.setCellStyle(style);
        // setCellValue(String) conserva DNI y evita que textos se interpreten como fórmulas.
        cell.setCellValue(value == null ? "" : value); return cell;
    }
    private static Cell number(Row row, int index, double value, CellStyle style) {
        Cell cell = row.createCell(index); cell.setCellStyle(style); cell.setCellValue(value); return cell;
    }
    private void value(Row row, int index, String v, CellStyle s) {
        text(row, index, v, s);
        if (v != null) widths[index] = Math.min(55, Math.max(widths[index], v.codePointCount(0, v.length()) + 3));
    }
    private static String label(String v) {
        if (v == null || v.isEmpty()) return "";
        if (v.equals("revision")) return "Revisión";
        String normalized = v.replace('_', ' ');
        return normalized.substring(0, 1).toUpperCase(Locale.ROOT) + normalized.substring(1);
    }
    void add(Entry e) {
        if (finished || count >= 1_048_575) throw new IllegalStateException("Límite de filas del reporte");
        Row r = detail.createRow(++count);
        int longest = 0;
        for (String v : new String[]{e.patient(), e.doctor(), e.specialty()}) {
            if (v != null) longest = Math.max(longest, v.codePointCount(0, v.length()));
        }
        r.setHeightInPoints(Math.min(100, 20 * Math.max(1, (longest + 49) / 50)));
        boolean alt = count % 2 == 0;
        CellStyle s = alt ? alternate : plain;
        value(r, 0, String.format(Locale.ROOT, "CIT-%06d", e.id()), s);
        Cell d = r.createCell(1); d.setCellStyle(alt ? dateAlt : date); d.setCellValue(e.date());
        number(r, 2, e.time().toSecondOfDay() / 86400.0, alt ? timeAlt : time);
        value(r, 3, e.patient(), s); value(r, 4, e.dni(), s);
        value(r, 5, e.doctor(), s); value(r, 6, e.specialty(), s);
        value(r, 7, label(e.modality()), s);
        value(r, 8, label(e.state()), stateStyles.getOrDefault(e.state(), s));
        value(r, 9, e.paymentState() == null ? "Sin pago" : label(e.paymentState()), s);
        if (e.amount() == null) { r.createCell(10).setCellStyle(s); }
        else number(r, 10, e.amount().doubleValue(), alt ? moneyAlt : money);
        value(r, 11, e.currency(), s);
        value(r, 12, "test".equals(e.environment()) ? "Prueba - sin dinero real" :
                "production".equals(e.environment()) ? "Producción" : e.environment(), s);
        counts.merge(counts.containsKey(e.state()) ? e.state() : "otro", 1, Integer::sum);
    }
    int count() { return count; }
    private void merged(int row, String text, CellStyle s) {
        Row r = summary.createRow(row); r.setHeightInPoints(row == 0 ? 32 : 22);
        text(r, 0, text, s); summary.addMergedRegion(new CellRangeAddress(row, row, 0, 2));
    }
    void finish() {
        if (finished) throw new IllegalStateException("Reporte finalizado");
        finished = true;
        for (int i = 0; i < widths.length; i++) detail.setColumnWidth(i, widths[i] * 256);
        detail.setAutoFilter(new CellRangeAddress(0, count, 0, HEADERS.size() - 1));
        summary.setDisplayGridlines(false);
        summary.setColumnWidth(0, 32 * 256); summary.setColumnWidth(1, 19 * 256); summary.setColumnWidth(2, 38 * 256);
        merged(0, "SISTEMA DE CITAS MÉDICAS", title);
        merged(1, "Reporte administrativo de citas", heading);
        merged(2, "Generado: " + generated, plain);
        merged(3, "Resumen del conjunto exportado (todos los resultados de los filtros).", plain);
        Row total = summary.createRow(5); total.setHeightInPoints(25);
        text(total, 0, "Total de citas", heading); number(total, 1, count, heading);
        Row h = summary.createRow(7); text(h, 0, "Estado de cita", heading); text(h, 1, "Cantidad", heading);
        int row = 8;
        for (Map.Entry<String, Integer> e : counts.entrySet()) {
            if (e.getKey().equals("otro") && e.getValue() == 0) continue;
            Row r = summary.createRow(row++); r.setHeightInPoints(22);
            text(r, 0, label(e.getKey()), stateStyles.getOrDefault(e.getKey(), plain)); number(r, 1, e.getValue(), plain);
        }
        merged(15, "Prueba = sin dinero real. Importe del pago no equivale a ingreso ni saldo.", plain);
        merged(16, "Sin pago: importe, moneda y ambiente vacíos. Uso administrativo confidencial.", plain);
        if (count == 0) merged(18, "No hay citas que coincidan con los filtros.", plain);
    }
}
