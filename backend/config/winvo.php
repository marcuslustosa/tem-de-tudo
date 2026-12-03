<?php

return [
    // Comissao paga ao vendedor por loja ativada (em centavos); 0 desliga o registro.
    'comissao_centavos' => (int) env('WINVO_COMISSAO_CENTAVOS', 0),
];
