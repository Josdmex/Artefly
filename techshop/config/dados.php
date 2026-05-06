<?php
// ============================================================
// config/dados.php — Dados e funções globais da TechShop
// ============================================================

define("NOME_LOJA",       "Artefly");
define("FRETE_GRATIS",    500.00);
define("FRETE_FIXO",      19.90);
define("MAX_PARCELAS",    12);
define("TAXA_JUROS",      0.0199);

// ── Catálogo de produtos ─────────────────────────────────────
//
// CAMPO "img": aceita três formatos:
//   1. Emoji:          "img" => "⌨️"
//   2. URL externa:    "img" => "https://site.com/foto.jpg"
//   3. Arquivo local:  "img" => "assets/img/teclado.jpg"
//      (coloque suas fotos em techshop/assets/img/)
//
$GLOBALS["produtos"] = [
    ["id"=>1,"nome"=>"Lapis de Colorir Profissionais",  "descricao"=>"Faber Castel, Lapis, Profissional, 320 unidades",       "preco"=>349.90,"categoria"=>"Lapis de Cor",  "estoque"=>23,"avaliacao"=>4.7,
     "img"=>"assets/img/lapis-profissional.jpg"],

    ["id"=>2,"nome"=>"Lapiseria Profissional", "descricao"=>"Não escreve sozinha, Ponta fina, Grafite",    "preco"=> 39.90,"categoria"=>"Lapiseira",  "estoque"=> 0,"avaliacao"=>4.2,
     "img"=>"assets/img/lapiseira.jpg"],

    ["id"=>3,"nome"=>"Sketchbook Personalizado",  "descricao"=>"24 folhas, Papel grosso, Capa grossa",          "preco"=>69.90,"categoria"=>"Sketchbooks",    "estoque"=> 5,"avaliacao"=>4.8,
     "img"=>"assets/img/sketchbook.jpg"],

    ["id"=>4,"nome"=>"Borracha Limpa Tipos",        "descricao"=>"Borracha, Limpa Tipos, Durabilidade", "preco"=>9.90,"categoria"=>"Borrachas",        "estoque"=>12,"avaliacao"=>4.5,
     "img"=>"assets/img/borracha.jpg"],

    ["id"=>5,"nome"=>"Papel Profissional",          "descricao"=>"Gramatura Alta, Papel bao",   "preco"=>39.90,"categoria"=>"Papel","estoque"=> 7,"avaliacao"=>4.9,
     "img"=>"assets/img/papel.jpg"],

    ["id"=>6,"nome"=>"Lapiseira Kit",      "descricao"=>"Kit 4 lapiseiras, Ponta fina, SD, 05, Profissional",    "preco"=> 179.90,"categoria"=>"Lapiseira",  "estoque"=>30,"avaliacao"=>4.1,
     "img"=>"assets/img/lapiseira-kit.jpg"],

    ["id"=>7,"nome"=>"Apontador a Manivela",      "descricao"=>"Apontador, Manivela, Qualidade, Com reservatório","preco"=>13.90,"categoria"=>"Apontadores",       "estoque"=> 2,"avaliacao"=>4.3,
     "img"=>"assets/img/apontador.jpg"],

    ["id"=>8,"nome"=>"Marcadores Profissionais",  "descricao"=>"120 cores, Não vaza",     "preco"=>249.90,"categoria"=>"Marca Textos",  "estoque"=> 0,"avaliacao"=>3.9,
     "img"=>"assets/img/marcadores.jpg"],
];

// ── Cupons válidos ───────────────────────────────────────────
$GLOBALS["cupons"] = [
    "BEMVINDO10"  => ["tipo"=>"percentual","valor"=>10,"descricao"=>"10% de desconto"],
    "Artefly20"  => ["tipo"=>"percentual","valor"=>20,"descricao"=>"20% de desconto"],
    "FRETE50"     => ["tipo"=>"fixo",      "valor"=>50,"descricao"=>"R$ 50 de desconto"],
    "BLACKFRIDAY" => ["tipo"=>"percentual","valor"=>30,"descricao"=>"30% Black Friday"],
];

// ── Usuários cadastrados (senha: Admin@2026 / User@2026) ─────
$GLOBALS["usuarios"] = [
    ["id"=>1,"nome"=>"Admin TechShop","email"=>"admin@techshop.com",
     "senha"=>password_hash("Admin@2026",PASSWORD_BCRYPT),"perfil"=>"admin"],
    ["id"=>2,"nome"=>"João Silva",    "email"=>"joao@email.com",
     "senha"=>password_hash("User@2026",PASSWORD_BCRYPT), "perfil"=>"cliente"],
];

// ── Funções utilitárias ──────────────────────────────────────

function moeda($v)   { return "R$ " . number_format($v,2,",","."); }
function sanitizar($t){ return htmlspecialchars(trim($t),ENT_QUOTES,"UTF-8"); }

function getProduto($id) {
    foreach ($GLOBALS["produtos"] as $p)
        if ($p["id"] == $id) return $p;
    return null;
}

function calcularCarrinho($itens) {
    $subtotal = 0;
    foreach ($itens as $id => $qtd) {
        $p = getProduto($id);
        if ($p) $subtotal += $p["preco"] * $qtd;
    }
    return $subtotal;
}

function aplicarCupom($subtotal, $codigo) {
    $codigo = strtoupper(trim($codigo));
    $cupons = $GLOBALS["cupons"];
    if (!array_key_exists($codigo, $cupons)) return ["ok"=>false,"desconto"=>0,"msg"=>"Cupom inválido"];
    $c = $cupons[$codigo];
    $desconto = $c["tipo"]==="percentual"
        ? round($subtotal * $c["valor"]/100, 2)
        : min($c["valor"], $subtotal);
    return ["ok"=>true,"desconto"=>$desconto,"msg"=>$c["descricao"]];
}

function calcularParcela($total, $n) {
    if ($n <= 3) return round($total / $n, 2);
    $t = TAXA_JUROS;
    return round($total * ($t * pow(1+$t,$n)) / (pow(1+$t,$n)-1), 2);
}

function stars($n) {
    return str_repeat("★",(int)$n) . str_repeat("☆",5-(int)$n);
}

// Renderiza imagem do produto:
// - Se for URL (http/https) → <img> com a URL
// - Se for caminho local (assets/...) → <img> com caminho relativo
// - Se for emoji ou texto curto → exibe como texto grande
function imgProduto($img, $nome, $classe = "prod-img", $base = "") {
    $alt = htmlspecialchars($nome, ENT_QUOTES, "UTF-8");
    if (str_starts_with($img, "http://") || str_starts_with($img, "https://")) {
        return "<img src='$img' alt='$alt' class='$classe' onerror=\"this.style.display='none';this.nextElementSibling.style.display='block'\">"
             . "<span class='prod-emoji-fallback' style='display:none'>📦</span>";
    }
    if (str_starts_with($img, "assets/")) {
        $src = $base . $img;
        return "<img src='$src' alt='$alt' class='$classe' onerror=\"this.style.display='none';this.nextElementSibling.style.display='block'\">"
             . "<span class='prod-emoji-fallback' style='display:none'>📦</span>";
    }
    // Emoji ou qualquer outra coisa
    return "<div class='prod-emoji'>$img</div>";
}

function badge($texto, $cor="gray") {
    $cores = ["green"=>"#e8f8f5;color:#2a9d8f","red"=>"#fdecea;color:#e63946",
              "blue"=>"#e8eaf6;color:#3949ab","gray"=>"#f0f0f0;color:#888",
              "orange"=>"#fff3e0;color:#e67e22"];
    $s = $cores[$cor] ?? $cores["gray"];
    return "<span style='display:inline-block;padding:2px 10px;border-radius:20px;font-size:11px;font-weight:bold;background:{$s}'>$texto</span>";
}

function validarEmail($e){ return filter_var($e,FILTER_VALIDATE_EMAIL)!==false; }
