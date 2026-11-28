<?php

function formatearCodigoCita(int $id): string
{
    if ($id <= 0) {
        throw new InvalidArgumentException(
            'Identificador de cita invalido.'
        );
    }

    return 'CIT-' . str_pad(
        (string)$id,
        6,
        '0',
        STR_PAD_LEFT
    );
}
