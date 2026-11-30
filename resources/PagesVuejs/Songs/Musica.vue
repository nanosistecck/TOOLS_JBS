<template>
  <div class="container">
    <h1 class="title">{{ musica.titulo }}</h1>
    <h2 class="artist">Artista: {{ musica.artista }}</h2>
    
    <!-- Controles de Fonte e Tom -->
    <div class="controls">
      <button @click="diminuirFonte">A-</button>
      <span>Tamanho da Fonte: {{ tamanhoFonte }}px</span>
      <button @click="aumentarFonte">A+</button>

      <button @click="transporTom(-1)">Tom -</button>
      <span>Tom Atual: {{ tomAtual }}</span>
      <button @click="transporTom(1)">Tom +</button>
    </div>

    <!-- Exibição da Letra e Cifras -->
    <div class="song">
      <div 
        v-for="linha in musica.letra" 
        :key="linha.linha" 
        class="line" 
        :style="{ fontSize: tamanhoFonte + 'px' }"
      >
        <span v-html="formatarLinha(linha)"></span>
      </div>
    </div>
  </div>
</template>

<script>
import toms from "@resources/plugins/toms.js"; // Arquivo utilitário para transposição

export default {
  props: {
    musica: Object
  },
  data() {
    return {
      tamanhoFonte: 18, // Tamanho inicial da fonte
      tomAtual: this.musica.tom_original, // Tom inicial da música
    };
  },
  methods: {
    aumentarFonte() {
      this.tamanhoFonte += 2;
    },
    diminuirFonte() {
      if (this.tamanhoFonte > 10) this.tamanhoFonte -= 2;
    },
    transporTom(passos) {
      this.tomAtual = toms.transpor(this.tomAtual, passos);
    },
    formatarLinha(linha) {
      let texto = linha.texto;
      let cifras = linha.cifras.map(cifra => ({
        ...cifra,
        acorde: toms.transpor(cifra.acorde, this.calcularPassos())
      }));

      // Inserir as cifras nas posições corretas dentro da string
      cifras.reverse().forEach(cifra => {
        texto = 
          texto.slice(0, cifra.posicao) + 
          `<span class="cifra">${cifra.acorde}</span>` + 
          texto.slice(cifra.posicao);
      });

      return texto;
    },
    calcularPassos() {
      return toms.diferencaTom(this.musica.tom_original, this.tomAtual);
    }
  }
};
</script>

<style scoped>
.container {
  max-width: 600px;
  margin: auto;
  text-align: center;
}

.title {
  font-size: 24px;
  font-weight: bold;
}

.artist {
  font-size: 18px;
  margin-bottom: 10px;
}

.controls {
  display: flex;
  justify-content: center;
  gap: 10px;
  margin-bottom: 20px;
}

button {
  padding: 5px 10px;
  font-size: 16px;
  cursor: pointer;
}

.song {
  text-align: left;
  font-family: monospace;
}

.line {
  white-space: pre-wrap;
  position: relative;
}

.cifra {
  font-size: 0.8em;
  font-weight: bold;
  color: blue;
  position: absolute;
  top: -1.2em;
}
</style>
