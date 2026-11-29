package pe.citas;

import java.io.ByteArrayInputStream;
import java.nio.charset.StandardCharsets;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.Base64;
import java.util.List;

public final class AdminReportFiltersCheck {
    private static final String NOW = "2026-11-28 20:00:00";

    private static ByteArrayInputStream input(String... fields) {
        StringBuilder text = new StringBuilder();
        for (String field : fields) {
            text.append(Base64.getEncoder().encodeToString(
                    field.getBytes(StandardCharsets.UTF_8))).append('\n');
        }
        return new ByteArrayInputStream(text.toString().getBytes(StandardCharsets.US_ASCII));
    }

    private static void check(boolean condition, String name) {
        if (!condition) throw new AssertionError(name);
        System.out.println("OK: " + name);
    }

    public static void main(String[] args) throws Exception {
        StringBuilder sql = new StringBuilder("WHERE 1=1");
        List<Object> params = new ArrayList<>();
        AdminReportFilters.read(input("", "", "", "", "", "", "", "", "", "0", NOW))
                .appendTo(sql, params);
        check(sql.toString().equals("WHERE 1=1") && params.isEmpty(), "Sin filtros");

        sql = new StringBuilder("WHERE 1=1");
        params.clear();
        AdminReportFilters.read(input("%Ana!%%", "%García%", "Cardiologia", "confirmada",
                "virtual", "aprobado", "2026-11-01", "2026-11-30", "doctor", "3", NOW))
                .appendTo(sql, params);
        check(sql.toString().contains("c.doctor_id = ? AND TIMESTAMP")
                && sql.toString().contains("d.cmp LIKE ? ESCAPE '!'")
                && sql.toString().contains("EXISTS (SELECT 1 FROM pagos")
                && sql.toString().contains("c.fecha <= ?"), "Filtros combinados y ficha");
        check(params.equals(List.of(3L, NOW, "%Ana!%%", "%Ana!%%", "%Ana!%%",
                "%García%", "%García%", "%García%", "%García%", "Cardiologia",
                "confirmada", "virtual", "aprobado", LocalDate.parse("2026-11-01"),
                LocalDate.parse("2026-11-30"))), "Orden de parametros y caracteres UTF-8");
        check(sql.chars().filter(c -> c == '?').count() == params.size(),
                "Numero de parametros SQL");
        check(!sql.toString().contains("Ana") && !sql.toString().contains("García"),
                "Valores personales fuera de SQL");

        sql = new StringBuilder("WHERE 1=1");
        params.clear();
        AdminReportFilters.read(input("", "", "", "", "", "sin_pago", "", "",
                "paciente", "7", NOW)).appendTo(sql, params);
        check(sql.toString().contains("NOT EXISTS") && params.equals(List.of(7L, NOW)),
                "Sin pago y ficha de paciente");

        try {
            AdminReportFilters.read(input("", "", "", "", "", "", "2026-12-01",
                    "2026-11-01", "", "0", NOW));
            throw new AssertionError("Rango invertido aceptado");
        } catch (IllegalArgumentException expected) {
            check(true, "Rango invertido rechazado");
        }

        try {
            AdminReportFilters.read(input("", "", "", "", "", "", "", "", "", "9", NOW));
            throw new AssertionError("Ficha invalida aceptada");
        } catch (IllegalArgumentException expected) {
            check(true, "Ficha invalida rechazada");
        }

        try {
            AdminReportFilters.read(input(""));
            throw new AssertionError("Protocolo incompleto aceptado");
        } catch (IllegalArgumentException expected) {
            check(true, "Protocolo incompleto rechazado");
        }
    }
}
