<script setup>
import { ref, computed } from "vue";
import { useForm, router, usePage } from "@inertiajs/vue3";

// Definir props corretamente
const props = defineProps({ resposta: String, status: String, arquivos: Array, UserId: String, url: String });

// Variáveis reativas
const SendMail = useForm({ emailUser: "", emailSendSelect:"Escolha um email" });

// Validação de email
const ValidateEmail = computed(() => {
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    if (emailRegex.test(SendMail.emailUser) && SendMail.emailUser !== ""){
        return true;
    }else if (emailRegex.test(SendMail.emailSendSelect) && SendMail.emailSendSelect !== ""){
        return true;
    }else {
        return false;
    }
    

});

// Função para envio
const sendingMail = () => {
    if (ValidateEmail.value) {
        sendEmail();
    } else {

    }
};

// Função assíncrona de envio do email
const sendEmail = async () => {
    try {
        router.post(route("enviar.email"), SendMail, {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (response) => {
                if (response.props.success) {
                    sucesso.value = response.props.message || "Arquivos enviados com sucesso.";
                    alert(sucesso.value);
                } else {
                    erro.value = "Erro ao enviar email.";
                }
            },
            onError: () => {
                erro.value = "Erro ao enviar email.";
            }
        });
    } catch (error) {
        erro.value = "Erro inesperado ao enviar email.";
    }
};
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
    }
    h2,h3,h4{
        text-align: center;
    }
    a{
        color: blue;
    }
    a:active{
        text-decoration: underline;
    }
    h3{
        margin-bottom: 38px;
    }
    input, textarea, select{
        border-radius: 5px;
    }
    button{
        width: 100%;
        padding: 15px;
        background: #003366;
        outline: none;
        border: none;
        font-weight: bold;
        margin-top: 19px;
    }
    .form-label{
        color: darkgrey;
    }
    .caixaemail{
        margin-top: 50px;
    }
</style>

<template>
    <Head title="Salvar Documentos 1.0" />
    <div class="indexpage">
        <LayoutIndexPages>
            <div class="container-fluid">
                <div class="container-sm">
                    <div class="row">
                        <div class="g-col-6">
                            <h4><Link :href="route('editarword.page')">Voltar pra página inicial</Link></h4>
                            <h2>Gerado com sucesso</h2>
                            <h3>Baixar arquivos</h3>

                            <table class="table table-striped">
                            <thead>
                                <tr>
                                <th scope="col">#</th>
                                <th scope="col">Titulo do documento</th>
                                <th scope="col">Baixar</th>
                                </tr>
                            </thead>
                            <tbody class="table-group-divider">

                                <tr v-for="(arquivo, index) in props.arquivos" :key="index">
                                <th scope="row">{{index}}</th>
                                <td>{{ arquivo }}</td>
                                <td>
                                    <a :href="`${url}/${arquivo}`" target="_blank"> Baixar </a>
                                </td>
                                </tr>

                            </tbody>
                            </table>
                            
                        </div>
                    </div>


                    <div class="row">
                        <div class="g-col-6">
                            <h3>Enviar por e-mail</h3>


                                <select id="emailSendSelect" v-model="SendMail.emailSendSelect" class="form-select" aria-label="Default select example" :disabled="SendMail.emailUser !== ''">
                                <option value="Escolha um email" selected>Escolha um email</option>
                                <option value="marcelo.sousa@friboi.com.br">marcelo.sousa@friboi.com.br</option>
                                </select>
                                
                            <div class="mb-3 caixaemail">
                                <label for="E-mail" class="form-label">Ou Digite seu E-mail</label>
                                <input required type="email" class="form-control" v-model="SendMail.emailUser" id="emailUser" placeholder="Digite seu E-mail" :disabled="SendMail.emailSendSelect !== 'Escolha um email'">
                            </div>

                            <div class="mb-3" v-if="SendMail.emailSendSelect!='Escolha um email' || SendMail.emailUser!=''">
                                    <button @click="sendingMail" type="button" class="btn btn-primary">Enviar E-mail</button>
                                </div>                    
            
                        </div>
                    </div>


                </div>
            </div>    
        </LayoutIndexPages>
    </div>
</template>