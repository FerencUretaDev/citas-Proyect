package pe.citas;

import org.apache.poi.ss.usermodel.CellType;
import org.apache.poi.ss.usermodel.DateUtil;
import org.apache.poi.ss.usermodel.Row;
import org.apache.poi.xssf.streaming.SXSSFWorkbook;
import org.apache.poi.xssf.usermodel.XSSFSheet;
import org.apache.poi.xssf.usermodel.XSSFWorkbook;

import java.io.ByteArrayInputStream;
import java.io.ByteArrayOutputStream;
import java.math.BigDecimal;
import java.time.LocalDate;
import java.time.LocalTime;
import java.time.ZonedDateTime;

/** Pruebas de escritura y reapertura XLSX, sin conexión a la BD. */
public final class CitasWorkbookCheck {
    private static int checks;
    private static void check(boolean ok, String name) {
        if (!ok) throw new AssertionError(name);
        checks++; System.out.println("OK: " + name);
    }
    private static CitasWorkbook.Entry entry(int id, String state, String payment,
                                             String amount, String environment) {
        return new CitasWorkbook.Entry(id, LocalDate.of(2026, 11, 29), LocalTime.of(9, 30),
                "=Texto ficticio", "00123456", "Doctor de prueba", "Medicina General",
                "presencial", state, payment, amount == null ? null : new BigDecimal(amount),
                amount == null ? null : "PEN", environment);
    }
    private static byte[] create(boolean empty) throws Exception {
        SXSSFWorkbook wb = new SXSSFWorkbook(20);
        try (wb; ByteArrayOutputStream out = new ByteArrayOutputStream()) {
            CitasWorkbook r = new CitasWorkbook(wb, ZonedDateTime.parse("2026-11-29T14:30:00-05:00[America/Lima]"));
            if (!empty) {
                r.add(entry(1, "confirmada", "aprobado", "80.00", "test"));
                r.add(entry(2, "atendida", null, null, null));
                r.add(entry(3, "cancelada", "cancelado", "50.00", "test"));
                r.add(entry(4, "pendiente", "revision", "80.00", "production"));
                for (int i = 5; i <= 124; i++) r.add(entry(i, "pendiente", null, null, null));
            }
            r.finish(); wb.write(out); return out.toByteArray();
        } finally { wb.dispose(); }
    }
    public static void main(String[] args) throws Exception {
        try (XSSFWorkbook wb = new XSSFWorkbook(new ByteArrayInputStream(create(false)))) {
            XSSFSheet s = wb.getSheet("Citas"); XSSFSheet r = wb.getSheet("Resumen");
            check(wb.getNumberOfSheets() == 2 && s != null && r != null, "Dos hojas");
            Row header = s.getRow(0), first = s.getRow(1), second = s.getRow(2);
            check(header.getLastCellNum() == 13 && header.getCell(9).getStringCellValue().equals("Estado financiero"), "Trece columnas");
            check(first.getCell(0).getStringCellValue().equals("CIT-000001") && s.getRow(124).getCell(0).getStringCellValue().equals("CIT-000124"), "Codigos y filas fuera de ventana streaming");
            check(first.getCell(4).getStringCellValue().equals("00123456"), "DNI conserva ceros iniciales");
            check(first.getCell(3).getCellType() == CellType.STRING && first.getCell(3).getStringCellValue().equals("=Texto ficticio"), "Texto no se convierte en formula");
            check(first.getCell(1).getCellType() == CellType.NUMERIC && DateUtil.isCellDateFormatted(first.getCell(1)) && first.getCell(1).getLocalDateTimeCellValue().toLocalDate().equals(LocalDate.of(2026,11,29)), "Fecha Excel real");
            check(first.getCell(2).getCellType() == CellType.NUMERIC && Math.abs(first.getCell(2).getNumericCellValue() - 34200.0/86400) < 1e-10, "Hora Excel real");
            check(first.getCell(10).getCellType() == CellType.NUMERIC && first.getCell(10).getNumericCellValue() == 80.0 && first.getCell(11).getStringCellValue().equals("PEN"), "Importe numerico y moneda");
            check(second.getCell(9).getStringCellValue().equals("Sin pago") && second.getCell(10).getCellType() == CellType.BLANK && second.getCell(12).getStringCellValue().isEmpty(), "Cita sin pago no inventa importe");
            check(first.getCell(12).getStringCellValue().contains("sin dinero real") && s.getRow(4).getCell(12).getStringCellValue().equals("Producción"), "Ambientes diferenciados");
            check(s.getCTWorksheet().getAutoFilter().getRef().equals("A1:M125") && s.getPaneInformation().isFreezePane() && s.getPaneInformation().getHorizontalSplitPosition() == 1, "Autofiltro y encabezado inmovilizado");
            check(first.getCell(8).getCellStyle().getFillForegroundColor() != s.getRow(3).getCell(8).getCellStyle().getFillForegroundColor(), "Colores por estado");
            check(r.getRow(5).getCell(1).getNumericCellValue() == 124 && r.getRow(8).getCell(1).getNumericCellValue() == 121 && r.getRow(9).getCell(1).getNumericCellValue() == 1 && r.getRow(10).getCell(1).getNumericCellValue() == 1 && r.getRow(11).getCell(1).getNumericCellValue() == 1, "Resumen coincide con filas exportadas");
            check(r.getRow(2).getCell(0).getStringCellValue().contains("29/11/2026 14:30:00 (Lima)"), "Fecha de generacion Lima");
        }
        try (XSSFWorkbook wb = new XSSFWorkbook(new ByteArrayInputStream(create(true)))) {
            check(wb.getSheet("Citas").getLastRowNum() == 0 && wb.getSheet("Resumen").getRow(5).getCell(1).getNumericCellValue() == 0, "Reporte vacio sin filas ficticias");
        }
        System.out.println("TOTAL: " + checks + "/15 comprobaciones de Excel superadas");
    }
}
