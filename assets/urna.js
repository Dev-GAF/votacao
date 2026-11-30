/* Arquivo de compatibilidade para teste local. Se o professor forneceu urna.js, use o original sem alteracoes. */
(() => {
  "use strict";
  
  const $ = (id) => document.getElementById(id);
  let numero = "", branco = false, bloqueada = false;
  const candidatosLista = Array.isArray(candidatos) ? candidatos : [];
  const achar = (n) => candidatosLista.find((c) => String(c.numero).padStart(2, "0") === n);
  
  function tela(nome) 
  {
    $("tela-votacao").hidden = nome !== "votacao";
    $("tela-fim").hidden = nome !== "fim";
    $("tela-aviso").hidden = nome !== "aviso";

    if (nome === "aviso")
      $("v-aviso").textContent = aviso || "Votação indisponível.";
  }

  function desenhar() 
  {
    $("v-seu-voto").hidden = !numero && !branco;
    $("v-linha-numero").hidden = branco;
    $("v-digitos").textContent = numero;

    const c = numero.length === 2 ? achar(numero) : null;

    $("v-candidato").hidden = !c;
    $("v-nulo").hidden = !(numero.length === 2 && !c);
    $("v-branco").hidden = !branco;
    $("v-foto-box").hidden = !c;

    if (c) 
    {
      $("v-nome").textContent = c.nome;
      $("v-chapa").textContent = c.chapa;
      $("v-foto").src = c.foto || "";
    }

    $("v-rodape").hidden = !(numero.length === 2 || branco);
  }

  function digitar(n) 
  {
    if (bloqueada || branco || numero.length >= 2) 
      return;
    numero += n;

    desenhar();
  }

  function corrigir() 
  {
    if (bloqueada) 
      return;
    numero = "";
    branco = false;

    desenhar();
  }

  function confirmar() 
  {
    if (bloqueada) 
      return;

    if (!branco && numero.length !== 2) 
      return;
    bloqueada = true;

    $("f-eleicao").value = eleicao.id;
    $("f-voto").value = branco ? "BRANCO" : numero;
    $("form-voto").submit();
  }
  document.querySelectorAll("[data-tecla]").forEach((b) =>
      b.addEventListener("click", () => digitar(b.dataset.tecla)),
    );

  $("btn-branco").addEventListener("click", () => {
    if (!bloqueada && !numero) 
    {
      branco = true;
      desenhar();
    }
  });

  $("btn-corrige").addEventListener("click", corrigir);
  $("btn-confirma").addEventListener("click", confirmar);

  document.addEventListener("keydown", (e) => {
    if (/^[0-9]$/.test(e.key)) 
      digitar(e.key);
    else if (e.key === "Backspace") 
      corrigir();
    else if (e.key === "Enter") 
      confirmar();
    else if (e.key.toLowerCase() === "b" && !numero && !bloqueada) 
    {
      branco = true;
      desenhar();
    }
  });

  if (tela === "aviso" || !eleicao) 
  {
    tela("aviso");
  } else if (tela === "fim") 
  {
    tela("fim");
  } else
  {
    $("v-eleicao").textContent = eleicao.titulo;
    $("v-cargo").textContent = eleicao.cargo;

    tela("votacao");
    desenhar();
  }
})();
