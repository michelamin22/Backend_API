# ============================================================
#  Prueba de humo de la API (con el servidor ya iniciado).
#  Uso:  powershell -ExecutionPolicy Bypass -File tests\smoke-test.ps1
# ============================================================
$base = "http://localhost:8000/api"
$ok = 0; $fail = 0

function Check($name, $scriptblock) {
    try {
        $r = & $scriptblock
        Write-Host ("  [OK]   " + $name) -ForegroundColor Green
        $script:ok++
        return $r
    } catch {
        Write-Host ("  [FAIL] " + $name + "  -> " + $_.Exception.Message) -ForegroundColor Red
        $script:fail++
    }
}

Write-Host ""
Write-Host "  Prueba de humo - Integration Hub API" -ForegroundColor Cyan
Write-Host "  ------------------------------------" -ForegroundColor DarkGray

Check "Health check" { Invoke-RestMethod "$base/health" }
Check "Stats"        { Invoke-RestMethod "$base/stats" }

Check "Importar clientes desde ERP"     { Invoke-RestMethod -Method Post "$base/integrations/erp/import/clients" }
Check "Importar stock desde ERP"        { Invoke-RestMethod -Method Post "$base/integrations/erp/import/stock" }
Check "Importar ventas desde ERP"       { Invoke-RestMethod -Method Post "$base/integrations/erp/import/sales" }
Check "Importar presupuestos desde ERP" { Invoke-RestMethod -Method Post "$base/integrations/erp/import/budgets" }
Check "Exportar presupuestos al ERP"    { Invoke-RestMethod -Method Post "$base/integrations/erp/export/budgets" }

$budgets = Check "Listar presupuestos" { Invoke-RestMethod "$base/budgets" }
$draft = $budgets.data | Where-Object { $_.status -eq 'borrador' } | Select-Object -First 1
if ($draft) {
    Check "Aprobar presupuesto $($draft.code) (dispara venta+stock+Botmaker+webhooks)" {
        Invoke-RestMethod -Method Patch -ContentType 'application/json' `
            -Body '{"status":"aprobado"}' "$base/budgets/$($draft.id)/status"
    }
}

Check "Crear cliente vía API" {
    Invoke-RestMethod -Method Post -ContentType 'application/json' `
        -Body '{"name":"Cliente de Prueba","phone":"5491100000000"}' "$base/clients"
}
Check "Enviar mensaje por Botmaker" {
    Invoke-RestMethod -Method Post -ContentType 'application/json' `
        -Body '{"phone":"5491145678901","name":"Test","text":"Mensaje de prueba"}' "$base/messages/send"
}
Check "Webhook entrante (stock.updated)" {
    Invoke-RestMethod -Method Post -ContentType 'application/json' `
        -Body '{"event":"stock.updated","data":{"sku":"SKU-100","stock_qty":500}}' "$base/webhooks/incoming"
}
Check "Listar entregas de webhooks" { Invoke-RestMethod "$base/webhooks/deliveries" }
Check "Listar logs de integracion"  { Invoke-RestMethod "$base/integrations/logs" }

Write-Host ""
Write-Host ("  Resultado: $ok OK / $fail FAIL") -ForegroundColor $(if ($fail -eq 0) {'Green'} else {'Red'})
Write-Host ""
