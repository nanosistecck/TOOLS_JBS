<script setup>
import { ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

// Definição das propriedades que podem ser passadas ao componente
defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    laravelVersion: String,
    phpVersion: String,
    UserId: String,
});

// Função para obter a data atual no formato correto para <input type="date">
const getDataFormatada = () => {
    let hoje = new Date();
    let dia = String(hoje.getDate()).padStart(2, '0');
    let mes = String(hoje.getMonth() + 1).padStart(2, '0'); // Mês começa do zero
    let ano = hoje.getFullYear();

    return `${ano}-${mes}-${dia}`; // Formato correto para <input type="date">
};

// Função para calcular a data do embarque, um dia antes da data de abate
const calcularDataEmbarque = (dataAbate) => {
    if (!dataAbate) return ''; // Se não houver data de abate, retorna vazio

    // Convertendo a data de abate para o formato Date
    const abateDate = new Date(dataAbate);

    // Subtrai um dia
    abateDate.setDate(abateDate.getDate());

    // Formata a data no formato YYYY-MM-DD para compatibilidade com input de data
    let dia = String(abateDate.getDate()).padStart(2, '0');
    let mes = String(abateDate.getMonth() + 1).padStart(2, '0');
    let ano = abateDate.getFullYear();

    return `${ano}-${mes}-${dia}`;
};

// Formulário reativo no Vue
const form = useForm({
    nomeProdutor: '',
    cpf: '',
    sif: '5616',
    nomeTerra: '',
    municipio: '',
    estado: 'PARÁ',
    totalAbater: '',
    dataAbate: '',
    dataEmbarque: '', 
    numeroGTAs: '',
    dataAssinatura: getDataFormatada(),
    modelo:'limpo'
});

const resultado = ref([]); // Armazena os links dos documentos gerados
const erro = ref(null); // Armazena mensagens de erro

// Função para enviar o formulário
const gerarDocumentos = async () => {
    try {
        erro.value = null;
        resultado.value = [];

        // Enviando os dados para o backend via Inertia.js
        form.post(route('gerar.documentos'), {
            preserveScroll: true,
            onSuccess: (response) => {
                if (form.success) {  
                    Inertia.visit(route('salvar.documentos'));
                } else {
                    erro.value = "Erro ao gerar documentos.";
                }
            },
            onError: () => {
                erro.value = "Erro ao processar a solicitação.";
            }
        });
    } catch (e) {
        erro.value = "Ocorreu um erro inesperado.";
    }
};

// Watch para atualizar a data do embarque sempre que a data de abate for alterada
watch(() => form.dataAbate, (novaDataAbate) => {
    form.dataEmbarque = calcularDataEmbarque(novaDataAbate);
}, { immediate: true }); // O immediate garante que a data de embarque seja calculada quando o componente for carregado

</script>


<style scoped>
    .row{
        padding-top: 3rem;
        padding-bottom: 3rem;
    }
    h2{
        font-size: 2rem;
        font-weight: bold;
        margin-bottom: 15px;
        text-align: center;
    }
    input, textarea{
        border-radius: 5px;
    }
    button{
        width: 100%;
        padding: 15px;
        background: #003366;
        outline: none;
        border: none;
        font-weight: bold;
    }
    .form-label{
        color: darkgrey;
    }
</style>
<template>
<AppHead title="Inicio"/>
    <div class="indexpage">
        <LayoutIndexPages>
            <div class="container-fluid">
                <div class="container-sm">
                    <div class="row">
                        <div class="g-col-6">
                            <h2>(MODELO B) & (CARTA DE GARANTIA) - USER: {{ UserId }}</h2>
                            <form @submit.prevent="gerarDocumentos">
                                <!-- Nome do Produtor -->
                                <div class="mb-3">
                                    <label for="nomeProdutor" class="form-label">Nome do produtor</label>
                                    <input required type="text" class="form-control" v-model="form.nomeProdutor" id="nomeProdutor" placeholder="Nome do produtor">
                                </div>

                                <!-- CPF -->
                                <div class="mb-3">
                                    <label for="cpf" class="form-label">CPF</label>
                                    <input required type="text" class="form-control" v-model="form.cpf" id="cpf" placeholder="CPF">
                                </div>

                                <!-- Nome da Terra -->
                                <div class="mb-3">
                                    <label for="nomeTerra" class="form-label">Nome da Terra</label>
                                    <input required type="text" class="form-control" v-model="form.nomeTerra" id="nomeTerra" placeholder="Nome da terra">
                                </div>

                                <!-- Município -->
                                <div class="mb-3">
                                    <label for="municipio" class="form-label">Município</label>
                                    <input required type="text" class="form-control" v-model="form.municipio" id="municipio" placeholder="Município">
                                </div>

                                <!-- Estado -->
                                <div class="mb-3">
                                    <label for="estado" class="form-label">Estado</label>
                                    <input required type="text" value="PARÁ" class="form-control" v-model="form.estado" id="estado" placeholder="Estado">
                                </div>

                                <!-- Total para Abater -->
                                <div class="mb-3">
                                    <label for="totalAbater" class="form-label">Total para o abate</label>
                                    <input type="number" class="form-control" v-model="form.totalAbater" id="totalAbater" placeholder="Total para abater">
                                </div>

                                <!-- Frigorífico -->
                                <div class="mb-3">
                                    <label for="frigorifico" class="form-label">Frigorífico</label>
                                    <input required type="text" class="form-control" id="frigorifico" value="JBS S/A" disabled>
                                </div>

                                <!-- SIF -->
                                <div class="mb-3">
                                    <label for="sif" class="form-label">SIF</label>
                                    <input required type="text" class="form-control" id="sif" v-model="form.sif"  value="5616">
                                </div>

                                <!-- Data do Abate -->
                                <div class="mb-3">
                                    <label for="dataAbate" class="form-label">Data do Abate</label>
                                    <input type="date" class="form-control" v-model="form.dataAbate" id="dataAbate">
                                </div>

                                <!-- Data do Embarque -->
                                <div class="mb-3">
                                    <label for="dataEmbarque" class="form-label">Data do Embarque</label>
                                    <input type="date" class="form-control" v-model="form.dataEmbarque" id="dataEmbarque">
                                </div>

                                <!-- Número dos GTAs -->
                                <div class="mb-3">
                                    <label for="numeroGTAs" class="form-label">Número dos GTAs</label>
                                    <textarea type="text" class="form-control" v-model="form.numeroGTAs" id="numeroGTAs" placeholder="Número dos GTAs ex: 123456-N, 45658-N"></textarea>
                                </div>

                                <!-- Data da Assinatura -->
                                <div class="mb-3">
                                    <label for="dataAssinatura" class="form-label">Data da Assinatura</label>
                                    <input required type="date" class="form-control" v-model="form.dataAssinatura" id="dataAssinatura">
                                </div>

                                <div class="mb-3">
                                    <label for="modelo" class="form-label">Modelo</label>
                                    <select required class="form-control" v-model="form.modelo" id="modelo">
                                        <option value="limpo">Modelo Limpo</option>
                                        <option value="ass_g">Modelo Ass G</option>
                                        <option value="digital">Modelo Digital</option>
                                    </select>
                                </div>


                                <!-- Botão de Envio -->
                                <div class="mb-3">
                                    <button type="submit" class="btn btn-primary">Enviar</button>
                                </div>
                            </form>
                            <br><br>

                            <Link :href="route('salvar.documentos')">Baixar arquivos</Link>
                            
                        </div>
                    </div>
                </div>
            </div>  
        </LayoutIndexPages>

    </div>
</template>
