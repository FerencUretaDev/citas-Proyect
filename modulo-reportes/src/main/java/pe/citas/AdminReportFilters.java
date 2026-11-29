package pe.citas;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.nio.charset.StandardCharsets;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.Base64;
import java.util.List;
import java.util.Set;

/** Predicados equivalentes a condicionesCitasAdmin del DAO PHP. */
final class AdminReportFilters {
    private final String[] values;

    private AdminReportFilters(String[] values) {
        this.values = values;
    }

    static AdminReportFilters read(InputStream input) throws IOException {
        BufferedReader reader = new BufferedReader(
                new InputStreamReader(input, StandardCharsets.US_ASCII));
        String[] values = new String[11];
        for (int i = 0; i < values.length; i++) {
            String line = reader.readLine();
            if (line == null || line.length() > 2048) {
                throw new IllegalArgumentException("Protocolo de filtros invalido");
            }
            values[i] = new String(Base64.getDecoder().decode(line),
                    StandardCharsets.UTF_8);
        }
        if (reader.readLine() != null) {
            throw new IllegalArgumentException("Protocolo de filtros invalido");
        }

        if (!Set.of("", "presencial", "virtual").contains(values[4])
                || !Set.of("", "sin_pago", "pendiente", "en_proceso", "aprobado",
                        "rechazado", "cancelado", "expirado", "reembolsado", "revision")
                        .contains(values[5])) {
            throw new IllegalArgumentException("Opcion de filtro invalida");
        }
        if (!values[6].isEmpty()) LocalDate.parse(values[6]);
        if (!values[7].isEmpty()) LocalDate.parse(values[7]);
        if (!values[6].isEmpty() && !values[7].isEmpty()
                && values[6].compareTo(values[7]) > 0) {
            throw new IllegalArgumentException("Rango de fechas invalido");
        }

        long id = Long.parseLong(values[9]);
        if (values[8].isEmpty() ? id != 0
                : id < 1 || !Set.of("paciente", "doctor").contains(values[8])) {
            throw new IllegalArgumentException("Ficha invalida");
        }
        LocalDateTime.parse(values[10].replace(' ', 'T'));
        return new AdminReportFilters(values);
    }

    void appendTo(StringBuilder sql, List<Object> params) {
        if (!values[8].isEmpty()) {
            sql.append(" AND ")
                .append(values[8].equals("paciente") ? "c.paciente_id" : "c.doctor_id")
                .append(" = ? AND TIMESTAMP(c.fecha,c.hora) >= ?")
                .append(" AND c.estado IN ('pendiente','confirmada')");
            params.add(Long.parseLong(values[9]));
            params.add(values[10]);
        }

        // Patrones LIKE ya escapados por patronDirectorio() en PHP.
        appendLike(sql, params, values[0], "p", false);
        appendLike(sql, params, values[1], "d", true);

        appendValue(sql, params, "d.especialidad = ?", values[2]);
        appendValue(sql, params, "c.estado = ?", values[3]);
        appendValue(sql, params, "c.modalidad = ?", values[4]);

        if (values[5].equals("sin_pago")) {
            sql.append(" AND NOT EXISTS (SELECT 1 FROM pagos g WHERE g.cita_id=c.id)");
        } else {
            appendValue(sql, params,
                    "EXISTS (SELECT 1 FROM pagos g WHERE g.cita_id=c.id AND g.estado=?)",
                    values[5]);
        }
        if (!values[6].isEmpty()) {
            sql.append(" AND c.fecha >= ?");
            params.add(LocalDate.parse(values[6]));
        }
        if (!values[7].isEmpty()) {
            sql.append(" AND c.fecha <= ?");
            params.add(LocalDate.parse(values[7]));
        }
    }

    private static void appendValue(StringBuilder sql, List<Object> params,
                                    String predicate, String value) {
        if (!value.isEmpty()) {
            sql.append(" AND ").append(predicate);
            params.add(value);
        }
    }

    private static void appendLike(StringBuilder sql, List<Object> params,
                                   String pattern, String alias, boolean doctor) {
        if (pattern.isEmpty()) return;
        sql.append(" AND (CONCAT_WS(' ', ").append(alias).append(".nombres, ")
                .append(alias).append(".apellidos) LIKE ? ESCAPE '!' OR ")
                .append("CONCAT_WS(' ', ").append(alias).append(".apellidos, ")
                .append(alias).append(".nombres) LIKE ? ESCAPE '!' OR ")
                .append(alias).append(".dni LIKE ? ESCAPE '!'");
        params.add(pattern);
        params.add(pattern);
        params.add(pattern);
        if (doctor) {
            sql.append(" OR d.cmp LIKE ? ESCAPE '!'");
            params.add(pattern);
        }
        sql.append(")");
    }
}
