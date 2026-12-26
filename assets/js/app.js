/* =========================================================
   1. CONFIGURAÇÕES
========================================================= */

const $ = id => document.getElementById(id);

const meses = [
    "Janeiro","Fevereiro","Março","Abril","Maio","Junho",
    "Julho","Agosto","Setembro","Outubro","Novembro","Dezembro"
];

const diasSemana = [
    "domingo","segunda-feira","terça-feira","quarta-feira",
    "quinta-feira","sexta-feira","sábado"
];

const tiposDia = [
    {value:"Trabalho",label:"Trabalho",code:"T"},
    {value:"F",label:"F — Folga",code:"F"},
    {value:"FR",label:"FR — Feriado",code:"FR"},
    {value:"L",label:"L — Licença",code:"L"},
    {value:"B",label:"B — Baixa",code:"B"},
    {value:"REC",label:"REC — Recuperação",code:"REC"},
    {value:"FE",label:"FE — Férias",code:"FE"},
    {value:"NL",label:"NL — Nojo",code:"NL"},
    {value:"AHP",label:"AHP — AHP",code:"AHP"},
    {value:"DE",label:"DE — Dias empresa",code:"DE"},
    {value:"FJ",label:"FJ — Falta justificada",code:"FJ"},
    {value:"FI",label:"FI — Falta injustificada",code:"FI"}
];

const tipoInfo = Object.fromEntries(tiposDia.map(t=>[t.value,t]));

const coresTipo = {
    Trabalho:"type-trabalho",F:"type-folga",FR:"type-feriado",
    L:"type-licenca",B:"type-baixa",REC:"type-recuperacao",
    FE:"type-ferias",NL:"type-nojo",AHP:"type-ahp",
    DE:"type-empresa",FJ:"type-fj",FI:"type-fi"
};


let currentMonth = new Date();
currentMonth = new Date(currentMonth.getFullYear(),currentMonth.getMonth(),1);

let selectedDate = new Date();
selectedDate.setHours(0,0,0,0);
let lastCalendarClick = null;

let pointsMonth = new Date(currentMonth);
let summaryMonth = new Date(currentMonth);
let viewingAbsencePeriod = false;
let periodType = null;
let periodStart = null;
let periodEnd = null;
let periodMonth = new Date(currentMonth);
let days = {};

/* =========================================================
   1.1. CONEXÃO COM A API
========================================================= */

const API_URL = "api/";

let mesesCarregados = new Set();
let historicoCompletoCarregado = false;



async function apiRequest(endpoint, options = {}) {

    try {

        const csrfToken = document.querySelector(
            'meta[name="csrf-token"]'
        )?.content;

        const method = (options.method || "GET").toUpperCase();

        const headers = {
            "Content-Type": "application/json",
            ...(options.headers || {})
        };

        // Envia CSRF nas operações que modificam dados.
        if (["POST", "PUT", "PATCH", "DELETE"].includes(method)) {

            if (!csrfToken) {
                throw new Error("Token de segurança não encontrado. Atualize a página.");
            }

            headers["X-CSRF-Token"] = csrfToken;

        }

        const response = await fetch(API_URL + endpoint, {
            ...options,
            method,
            credentials: "same-origin",
            headers
        });

        const result = await response.json();

        if (!response.ok) {

            const error = new Error(
                result.erro ||
                result.mensagem ||
                "Erro ao comunicar com o servidor."
            );

            error.dados = result;

            throw error;

        }

        return result;

    } catch (error) {

        console.error("Erro na API:", error);

        throw error;

    }

}




/* =========================================================
   CARREGAR UM MÊS DO BANCO
========================================================= */

async function carregarMes(ano, mes) {

    const chave = `${ano}-${String(mes).padStart(2, "0")}`;

    if (mesesCarregados.has(chave)) {
        return;
    }

    const resultado = await apiRequest(
        `carregar_dias.php?ano=${ano}&mes=${mes}`
    );

    const registros = resultado.dias || {};

    Object.entries(registros).forEach(([data, registro]) => {

        days[data] = {
            type: registro.type || "Trabalho",
            plannedIn: registro.plannedIn || "09:00",
            plannedOut: registro.plannedOut || "17:30",
            breakMinutes: Number(registro.breakMinutes ?? 30),
            note: registro.note || "",
            punchIn: registro.punchIn || null,
            punchOut: registro.punchOut || null
        };

    });

    mesesCarregados.add(chave);

}


/* =========================================================
   GARANTIR CARREGAMENTO DO MÊS
========================================================= */

async function garantirMesCarregado(date) {

    const ano = date.getFullYear();
    const mes = date.getMonth() + 1;

    await carregarMes(ano, mes);

}


/* =========================================================
   CARREGAR MÊS E MESES VIZINHOS DO CALENDÁRIO
========================================================= */

async function carregarMesesCalendario(date = currentMonth) {

    const centro = new Date(
        date.getFullYear(),
        date.getMonth(),
        1
    );

    const anterior = new Date(
        centro.getFullYear(),
        centro.getMonth() - 1,
        1
    );

    const proximo = new Date(
        centro.getFullYear(),
        centro.getMonth() + 1,
        1
    );

    await Promise.all([
        carregarMes(centro.getFullYear(), centro.getMonth() + 1),
        carregarMes(anterior.getFullYear(), anterior.getMonth() + 1),
        carregarMes(proximo.getFullYear(), proximo.getMonth() + 1)
    ]);

}


/* =========================================================
   RECARREGAR TODOS OS MESES DE UM PERÍODO
========================================================= */

async function recarregarPeriodo(inicio, fim) {

    const meses = new Set();
    let atual = parseKey(inicio);
    const final = parseKey(fim);

    while (atual <= final) {

        meses.add(
            `${atual.getFullYear()}-${String(atual.getMonth() + 1).padStart(2, "0")}`
        );

        atual = addDays(atual, 1);

    }

    meses.forEach(chave => mesesCarregados.delete(chave));

    for (const chave of meses) {

        const [ano, mes] = chave.split("-").map(Number);

        await carregarMes(ano, mes);

    }

}


/* =========================================================
   CARREGAR HISTÓRICO COMPLETO
   Requer o parâmetro todos=1 em carregar_dias.php.
========================================================= */

async function carregarHistoricoCompleto() {

    if (historicoCompletoCarregado) return;

    const resultado = await apiRequest("carregar_dias.php?todos=1");
    const registros = resultado.dias || {};

    Object.entries(registros).forEach(([data, registro]) => {

        days[data] = {
            type: registro.type || "Trabalho",
            plannedIn: registro.plannedIn || "09:00",
            plannedOut: registro.plannedOut || "17:30",
            breakMinutes: Number(registro.breakMinutes ?? 30),
            note: registro.note || "",
            punchIn: registro.punchIn || null,
            punchOut: registro.punchOut || null
        };

    });

    historicoCompletoCarregado = true;

}


/* =========================================================
   SALVAR DIA NO BANCO
========================================================= */

async function salvarDiaNoBanco(data, registro) {

    return await apiRequest("salvar_dia.php", {

        method: "POST",

        body: JSON.stringify({

            date: data,
            type: registro.type,
            plannedIn: registro.plannedIn,
            plannedOut: registro.plannedOut,
            breakMinutes: registro.breakMinutes,
            note: registro.note

        })

    });

}


/* =========================================================
   2. FUNÇÕES AUXILIARES
========================================================= */

function dateKey(date){
    const y=date.getFullYear();
    const m=String(date.getMonth()+1).padStart(2,"0");
    const d=String(date.getDate()).padStart(2,"0");
    return `${y}-${m}-${d}`;
}

function parseKey(key){
    const [y,m,d]=key.split("-").map(Number);
    return new Date(y,m-1,d);
}

function addDays(date,amount){
    const result=new Date(date);
    result.setDate(result.getDate()+amount);
    return result;
}

function getDay(date){
    return days[dateKey(date)]||createDefaultDay();
}

function createDefaultDay(type="Trabalho"){
    return {
        type,
        plannedIn:"09:00",
        plannedOut:"17:30",
        breakMinutes:30,
        note:"",
        punchIn:null,
        punchOut:null
    };
}



function formatDate(date){
    return date.toLocaleDateString("pt-BR");
}

function formatDateLong(date){
    return date.toLocaleDateString("pt-BR",{
        day:"2-digit",month:"long",year:"numeric"
    });
}

function formatHours(minutes){
    const sign=minutes<0?"−":"";
    minutes=Math.abs(minutes);
    const hours=Math.floor(minutes/60);
    const mins=minutes%60;
    return `${sign}${hours}h${String(mins).padStart(2,"0")}`;
}

function minutesBetween(start,end){
    if(!start||!end)return 0;
    const [h1,m1]=start.split(":").map(Number);
    const [h2,m2]=end.split(":").map(Number);
    let result=(h2*60+m2)-(h1*60+m1);
    if(result<0)result+=1440;
    return result;
}

function workedMinutes(data){
    if(!data.punchIn||!data.punchOut)return 0;
    const elapsed=Math.floor((new Date(data.punchOut)-new Date(data.punchIn))/60000);
    // O cronómetro corre continuamente; os 30 minutos de almoço são descontados no cálculo.
    return Math.max(0,elapsed-Number(data.breakMinutes??30));
}

function plannedMinutes(data){
    if(data.type!=="Trabalho")return 0;
    return Math.max(0,
        minutesBetween(data.plannedIn,data.plannedOut)
        -Number(data.breakMinutes??30)
    );
}

function displayType(type){
    return tipoInfo[type]?.label||type;
}

function timeFromISO(value){
    if(!value)return "—";
    return new Date(value).toLocaleTimeString("pt-BR",{
        hour:"2-digit",minute:"2-digit"
    });
}

function showToast(message){
    const toast=$("toast");
    toast.textContent=message;
    toast.classList.add("show");
    clearTimeout(showToast.timeout);
    showToast.timeout=setTimeout(()=>toast.classList.remove("show"),2500);
}

function mostrarAlertaPontos(detalhes) {

    const linhas = detalhes.map(item => {

        const data = formatDate(parseKey(item.data));

        const entrada = item.entrada
            ? `Entrada: ${item.entrada}`
            : "Entrada não registrada";

        const saida = item.saida
            ? `Saída: ${item.saida}`
            : "Saída não registrada";

        return `${data}\n${entrada}\n${saida}`;

    });

    alert(
        "Algumas datas não foram alteradas porque já possuem registros de trabalho:\n\n" +
        linhas.join("\n\n") +
        "\n\nOs registros de ponto foram preservados."
    );

}

function monthValue(date){
    return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,"0")}`;
}

async function setMonthFromInput(value){

    if (!value) return;

    const [year, month] = value.split("-").map(Number);
    pointsMonth = new Date(year, month - 1, 1);

    try {

        await garantirMesCarregado(pointsMonth);
        renderPoints();

    } catch (error) {

        showToast(error.message || "Não foi possível carregar este mês.");

    }

}

/* =========================================================
   3. DADOS DE DEMONSTRAÇÃO
========================================================= */

/* =========================================================
   4. LEGENDA E CALENDÁRIO PRINCIPAL
========================================================= */

function renderLegend(){
    const legend=$("calendarLegend");
    legend.innerHTML="";

    tiposDia.forEach(type=>{
        const item=document.createElement("span");
        const marker=document.createElement("i");
        const sample=document.createElement("div");

        sample.className=`calendar-day ${coresTipo[type.value]||""}`;
        marker.style.background=getComputedStyle(sample).backgroundColor;

        item.append(marker,document.createTextNode(type.label));
        legend.appendChild(item);
    });
}

function renderCalendar(){
    $("monthTitle").textContent=
        `${meses[currentMonth.getMonth()]} ${currentMonth.getFullYear()}`;

    const first=new Date(currentMonth.getFullYear(),currentMonth.getMonth(),1);
    const offset=(first.getDay()+6)%7;
    const start=addDays(first,-offset);
    const grid=$("calendarGrid");

    grid.innerHTML="";

    for(let i=0;i<42;i++){
        const date=addDays(start,i);
        const data=getDay(date);
        const key=dateKey(date);
        const current=date.getMonth()===currentMonth.getMonth();
        const selected=key===dateKey(selectedDate);

        const btn=document.createElement("button");
        btn.type="button";
        btn.className=`calendar-day ${coresTipo[data.type]||"type-trabalho"}`;

        if(!current)btn.classList.add("other-month");
        if(selected)btn.classList.add("selected");

        const number=document.createElement("span");
        number.className="day-number";
        number.textContent=date.getDate();

        const description=document.createElement("span");
        description.className="day-description";
        description.textContent=data.type==="Trabalho"
            ?"Trabalho":(tipoInfo[data.type]?.code||data.type);

        btn.append(number,description);

        btn.addEventListener("click", async () => {

            const now = Date.now();
            const isDoubleClick = lastCalendarClick
                && lastCalendarClick.key === key
                && now - lastCalendarClick.time < 450;

            selectedDate = new Date(date);
            selectedDate.setHours(0, 0, 0, 0);

            if (!current) {

                currentMonth = new Date(
                    date.getFullYear(),
                    date.getMonth(),
                    1
                );

                try {

                    await carregarMesesCalendario(currentMonth);

                } catch (error) {

                    showToast(error.message || "Não foi possível carregar este mês.");
                    return;

                }

            }

            if (isDoubleClick) {

                lastCalendarClick = null;
                renderAll();
                await openModal(selectedDate);
                return;

            }

            lastCalendarClick = { key, time: now };
            renderAll();

        });

        grid.appendChild(btn);
    }

    $("todayLabel").textContent=formatDate(new Date());
}

/* =========================================================
   5. REGISTROS DO DIA E HORAS PREVISTAS
========================================================= */

function renderSelectedDay(){
    const data=getDay(selectedDate);

    $("selectedDateTitle").textContent=
        `${diasSemana[selectedDate.getDay()]}, ${formatDate(selectedDate)}`;

    $("dayStatus").textContent=displayType(data.type);

    $("plannedShift").textContent=data.type==="Trabalho"
        ?`${data.plannedIn||"—"} – ${data.plannedOut||"—"}`
        :displayType(data.type);

    $("plannedDuration").textContent=data.type==="Trabalho"
        ?`${formatHours(plannedMinutes(data))} previstas`
        :"Sem jornada prevista";

    const isToday=dateKey(selectedDate)===dateKey(new Date());
    const isWorking=data.type==="Trabalho";
    const isOpen=Boolean(data.punchIn&&!data.punchOut);
    const completed=Boolean(data.punchOut);
    const disabled=!isToday||!isWorking||completed;

    $("timerBtn").disabled=disabled;
    $("floatingPunch").disabled=disabled;

    $("timerBtn").className="timer-btn"+(isOpen?" checkout":"");
    $("floatingPunch").className="floating-punch"+(isOpen?" checkout":"");

    const buttonIcon=isOpen
        ?'<i class="fa-solid fa-stop"></i>'
        :'<i class="fa-solid fa-play"></i>';

    $("timerBtn").innerHTML=
        `${buttonIcon}<span>${isOpen?"Saída":"Entrada"}</span>`;
    $("floatingPunch").innerHTML=buttonIcon;

    $("floatingPunch").setAttribute(
        "aria-label",isOpen?"Registrar saída":"Registrar entrada"
    );

    $("timerState").textContent=isOpen
        ?"JORNADA EM ANDAMENTO"
        :completed?"JORNADA FINALIZADA":"PRONTO PARA COMEÇAR?";

    $("timerHint").textContent=!isToday
        ?"O check-in rápido fica disponível para hoje."
        :!isWorking
            ?"Este dia não está marcado como trabalho."
            :isOpen
                ?"Sua jornada está em andamento."
                :completed
                    ?"Os registros de hoje foram concluídos."
                    :"Registre sua entrada para iniciar.";

    updateTimer();
    renderTodayRecords(data);
}

function renderTodayRecords(data){
    const container=$("todayRecords");
    container.innerHTML="";

    if(!data.punchIn&&!data.punchOut){
        const empty=document.createElement("p");
        empty.className="empty";
        empty.textContent="Nenhum ponto registrado neste dia.";
        container.appendChild(empty);
        return;
    }

    const key=dateKey(selectedDate);
    if(data.punchIn)addRecordLine(container,"Entrada",timeFromISO(data.punchIn),
        ()=>openPunchEdit(key,"entrada",data.punchIn));
    if(data.punchOut)addRecordLine(container,"Saída",timeFromISO(data.punchOut),
        ()=>openPunchEdit(key,"saida",data.punchOut));

    if(data.punchIn&&data.punchOut){
        addRecordLine(container,"Total trabalhado",formatHours(workedMinutes(data)));
    }
}

function addRecordLine(container,title,value,onEdit){
    const line=document.createElement(onEdit?"button":"div");
    line.className="record-line";
    if(onEdit){
        line.type="button";
        line.classList.add("editable-record");
        line.title="Clique duas vezes para editar o horário";
        line.setAttribute("aria-label",`${title}, ${value}. Editar horário`);
        line.addEventListener("dblclick",onEdit);
        line.addEventListener("keydown",event=>{
            if(event.key==="Enter"||event.key===" "){
                event.preventDefault();
                onEdit();
            }
        });
    }

    const strong=document.createElement("strong");
    strong.textContent=title;

    const span=document.createElement("span");
    span.textContent=value;

    line.append(strong,span);
    container.appendChild(line);
}

let punchEditTarget=null;

function openPunchEdit(date,action,instant){
    punchEditTarget={date,action};
    $("punchEditTitle").textContent=action==="entrada"?"Editar entrada":"Editar saída";
    $("punchEditDate").textContent=formatDate(parseKey(date));
    const local=new Date(instant);
    $("punchEditTime").value=
        String(local.getHours()).padStart(2,"0")+":"+
        String(local.getMinutes()).padStart(2,"0");
    $("punchEditError").hidden=true;
    $("punchEditBackdrop").classList.add("open");
    $("punchEditTime").focus();
}

function closePunchEdit(){
    $("punchEditBackdrop").classList.remove("open");
    punchEditTarget=null;
}

$("cancelPunchEdit").addEventListener("click",closePunchEdit);
$("punchEditBackdrop").addEventListener("click",event=>{
    if(event.target===$("punchEditBackdrop"))closePunchEdit();
});
document.addEventListener("keydown",event=>{
    if(event.key==="Escape" && $("punchEditBackdrop").classList.contains("open")){
        closePunchEdit();
    }
});

$("punchEditForm").addEventListener("submit",async event=>{
    event.preventDefault();
    if(!punchEditTarget)return;
    const {date,action}=punchEditTarget;
    const save=$("savePunchEdit");
    save.disabled=true;
    $("punchEditError").hidden=true;
    try{
        const result=await apiRequest("editar_ponto.php",{
            method:"POST",
            body:JSON.stringify({
                date,acao:action,hora:$("punchEditTime").value,
                timezone:Intl.DateTimeFormat().resolvedOptions().timeZone
            })
        });
        const record=days[date];
        if(record){
            record.punchIn=result.punchIn;
            record.punchOut=result.punchOut;
        }
        closePunchEdit();
        renderAll();
        showToast("Horário atualizado com sucesso!");
    }catch(error){
        $("punchEditError").textContent=error.message||"Não foi possível salvar o horário.";
        $("punchEditError").hidden=false;
    }finally{
        save.disabled=false;
    }
});

/* =========================================================
   6. CRONÔMETRO E PONTO
========================================================= */

function updateTimer(){
    const data=getDay(selectedDate);

    if(!data.punchIn||data.punchOut){
        $("timerDisplay").textContent="00:00:00";
        return;
    }

    const seconds=Math.max(0,Math.floor(
        (Date.now()-new Date(data.punchIn).getTime())/1000
    ));

    const hours=String(Math.floor(seconds/3600)).padStart(2,"0");
    const minutes=String(Math.floor((seconds%3600)/60)).padStart(2,"0");
    const secs=String(seconds%60).padStart(2,"0");

    $("timerDisplay").textContent=`${hours}:${minutes}:${secs}`;
}

async function registerPunch(){

    const today = new Date();
    const key = dateKey(today);

    try {

        await garantirMesCarregado(today);

        const data = getDay(today);

        if (data.type !== "Trabalho") {

            showToast("Este dia não está marcado como trabalho.");
            return;

        }

        if (data.punchOut) {

            showToast("Os registros deste dia já foram concluídos.");
            return;

        }

        const acao = data.punchIn ? "saida" : "entrada";

        const resultado = await apiRequest("salvar_ponto.php", {

            method: "POST",

            body: JSON.stringify({

                date: key,
                acao: acao

            })

        });

        mesesCarregados.delete(
            `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}`
        );

        await carregarMes(
            today.getFullYear(),
            today.getMonth() + 1
        );

        selectedDate = new Date(
            today.getFullYear(),
            today.getMonth(),
            today.getDate()
        );

        renderAll();

        showToast(
            resultado.mensagem ||
            (acao === "entrada"
                ? "Entrada registrada com sucesso!"
                : "Saída registrada com sucesso!")
        );

    } catch (error) {

        showToast(error.message || "Não foi possível registrar o ponto.");

    }

}

$("timerBtn").addEventListener("click",registerPunch);
$("floatingPunch").addEventListener("click",registerPunch);

/* =========================================================
   7. RESUMO DE HORAS
========================================================= */

function renderStats(){
    const year=summaryMonth.getFullYear();
    const month=summaryMonth.getMonth();
    const totalDays=new Date(year,month+1,0).getDate();

    let planned=0;
    let worked=0;
    const rows=[];

    for(let day=1;day<=totalDays;day++){
        const date=new Date(year,month,day);
        const data=getDay(date);
        const isWorkday=data.type==="Trabalho";
        const plannedDay=isWorkday?plannedMinutes(data):0;
        const workedDay=isWorkday?workedMinutes(data):0;
        const isOpen=Boolean(data.punchIn&&!data.punchOut);
        const hasPunch=Boolean(data.punchIn||data.punchOut);
        const dailyBalance=isWorkday&&!isOpen?workedDay-plannedDay:null;

        planned+=plannedDay;
        worked+=workedDay;

        rows.push({date,data,isWorkday,plannedDay,workedDay,dailyBalance,isOpen,hasPunch});
    }

    const balance=worked-planned;

    $("reportPlanned").textContent=formatHours(planned);
    $("reportWorked").textContent=formatHours(worked);
    $("reportBalance").textContent=formatHours(balance);
    $("reportBalance").className=balance>=0?"positive":"negative";

    $("summaryMonthPicker").value=monthValue(summaryMonth);
    $("summaryMonthLabel").textContent=
        `Relatório mensal · ${meses[month]} ${year}`;
    $("summaryMonthDescription").textContent=
        `Histórico de ${meses[month]} de ${year}, com ${formatHours(planned)} previstas, ${formatHours(worked)} registadas e saldo de ${formatHours(balance)}.`;

    renderReportHistory(rows);
}

function renderReportHistory(rows){
    const body=$("reportHistoryBody");
    body.innerHTML="";

    rows.forEach(row=>{
        const {date,data,isWorkday,plannedDay,workedDay,dailyBalance,isOpen,hasPunch}=row;
        const tr=document.createElement("tr");

        if(!isWorkday)tr.classList.add("absence-row");

        const dateCell=document.createElement("td");
        dateCell.innerHTML=`${formatDate(date)}<div class="day-name">${diasSemana[date.getDay()]}</div>`;

        const typeCell=document.createElement("td");
        typeCell.textContent=displayType(data.type);

        const entryCell=document.createElement("td");
        entryCell.textContent=timeFromISO(data.punchIn);
        if(!data.punchIn)entryCell.className="pending";

        const exitCell=document.createElement("td");
        exitCell.textContent=data.punchOut?timeFromISO(data.punchOut):(isOpen?"Em andamento":"—");
        if(!data.punchOut)exitCell.className="pending";

        const plannedCell=document.createElement("td");
        plannedCell.className="numeric";
        plannedCell.textContent=isWorkday?formatHours(plannedDay):"—";

        const workedCell=document.createElement("td");
        workedCell.className="numeric";
        workedCell.textContent=isOpen?"Em andamento":(isWorkday?formatHours(workedDay):(hasPunch?formatHours(workedDay):"—"));
        if(isOpen)workedCell.classList.add("pending");

        const balanceCell=document.createElement("td");
        balanceCell.className="numeric report-balance";
        if(dailyBalance===null){
            balanceCell.textContent="—";
            balanceCell.classList.add("pending");
        }else{
            balanceCell.textContent=formatHours(dailyBalance);
            balanceCell.classList.add(dailyBalance>=0?"positive":"negative");
        }

        tr.append(dateCell,typeCell,entryCell,exitCell,plannedCell,workedCell,balanceCell);
        body.appendChild(tr);
    });

    $("reportFootnote").textContent=
        "O saldo diário corresponde às horas registadas menos as horas previstas. Registos ainda em andamento não entram no total de horas registadas nem no saldo diário. Dias sem jornada prevista aparecem com traço (—).";
}

/* =========================================================
   8. HISTÓRICO DE PONTOS COM SELETOR DE MÊS
========================================================= */

function renderPoints(){
    $("pointsMonthPicker").value=monthValue(pointsMonth);

    const list=$("pointsList");
    list.innerHTML="";

    const records=Object.keys(days)
        .sort()
        .filter(key=>{
            const date=parseKey(key);
            const data=days[key];

            return date.getMonth()===pointsMonth.getMonth()
                &&date.getFullYear()===pointsMonth.getFullYear()
                &&(data.punchIn||data.punchOut);
        })
        .reverse();

    records.forEach(key=>{
        const date=parseKey(key);
        const data=days[key];

        const card=document.createElement("div");
        card.className="record-card";

        const details=document.createElement("div");
        const title=document.createElement("strong");
        title.textContent=formatDate(date);

        const subtitle=document.createElement("small");
        subtitle.textContent=
            `Entrada: ${timeFromISO(data.punchIn)} · Saída: ${data.punchOut?timeFromISO(data.punchOut):"Pendente"}`;

        details.append(title,subtitle);

        const hours=document.createElement("span");
        hours.className="record-hours";
        hours.textContent=data.punchOut
            ?formatHours(workedMinutes(data))
            :"Em andamento";

        card.append(details,hours);

        card.addEventListener("click", async () => {

            selectedDate = new Date(date);
            currentMonth = new Date(date.getFullYear(), date.getMonth(), 1);

            try {

                await carregarMesesCalendario(currentMonth);
                showPage("homePage");
                renderAll();

            } catch (error) {

                showToast(error.message || "Não foi possível carregar este mês.");

            }

        });

        list.appendChild(card);
    });

    if(!list.children.length){
        const empty=document.createElement("p");
        empty.className="empty";
        empty.textContent="Nenhum registro neste mês.";
        list.appendChild(empty);
    }
}

$("pointsMonthPicker").addEventListener("change", async event => {

    await setMonthFromInput(event.target.value);

});

$("summaryMonthPicker").addEventListener("change", async event => {

    if (!event.target.value) return;

    const [year, month] = event.target.value.split("-").map(Number);
    summaryMonth = new Date(year, month - 1, 1);

    try {

        await garantirMesCarregado(summaryMonth);
        renderStats();

    } catch (error) {

        showToast(error.message || "Não foi possível carregar o resumo deste mês.");

    }

});

/* =========================================================
   9. AUSÊNCIAS — BOTÕES DE TIPOS
========================================================= */

const absenceButtons=[
    {type:"F",icon:"fa-mug-hot"},
    {type:"FR",icon:"fa-calendar-day"},
    {type:"L",icon:"fa-file-medical"},
    {type:"B",icon:"fa-notes-medical"},
    {type:"REC",icon:"fa-heart-pulse"},
    {type:"FE",icon:"fa-umbrella-beach"},
    {type:"NL",icon:"fa-ribbon"},
    {type:"AHP",icon:"fa-user-clock"},
    {type:"DE",icon:"fa-building"},
    {type:"FJ",icon:"fa-file-circle-check"},
    {type:"FI",icon:"fa-circle-exclamation"}
];

function populateAbsenceFilter(){
    const select=$("absenceFilter");
    select.innerHTML='<option value="all">Todos os tipos</option>';

    tiposDia.filter(type=>type.value!=="Trabalho").forEach(type=>{
        const option=document.createElement("option");
        option.value=type.value;
        option.textContent=type.label;
        select.appendChild(option);
    });
}

$("absenceFilter").addEventListener("change",renderAbsences);

function renderAbsenceActions(){
    const container=$("absenceActions");
    container.innerHTML="";

    absenceButtons.forEach(item=>{
        const info=tipoInfo[item.type];
        const button=document.createElement("button");

        button.className="absence-action";
        button.type="button";

        const icon=document.createElement("i");
        icon.className=`fa-solid ${item.icon}`;

        const label=document.createElement("span");
        label.textContent=info.label;

        const plus=document.createElement("i");
        plus.className="fa-solid fa-plus";

        button.append(icon,label,plus);
        button.addEventListener("click",()=>openPeriodModal(item.type));

        container.appendChild(button);
    });
}

/* Agrupa dias consecutivos do mesmo tipo para mostrar períodos */
function getAbsenceGroups(){
    const keys=Object.keys(days)
        .filter(key=>days[key].type!=="Trabalho")
        .sort();

    const groups=[];

    keys.forEach(key=>{
        const type=days[key].type;
        const date=parseKey(key);
        const last=groups[groups.length-1];

        if(last&&last.type===type&&
           dateKey(addDays(parseKey(last.end),1))===key){
            last.end=key;
            last.count++;
        }else{
            groups.push({type,start:key,end:key,count:1});
        }
    });

    return groups;
}

function renderAbsences(){
    const list=$("absenceList");
    list.innerHTML="";

    const selectedType=$("absenceFilter").value;
    const groups=getAbsenceGroups()
        .filter(group=>selectedType==="all"||group.type===selectedType)
        .reverse();

    groups.forEach(group=>{
        const card=document.createElement("div");
        card.className="record-card";

        const details=document.createElement("div");
        const title=document.createElement("strong");
        title.textContent=displayType(group.type);

        const subtitle=document.createElement("small");
        subtitle.textContent=group.start===group.end
            ?`${formatDate(parseKey(group.start))} · 1 dia`
            :`${formatDate(parseKey(group.start))} até ${formatDate(parseKey(group.end))} · ${group.count} dias`;

        details.append(title,subtitle);

        const action=document.createElement("span");
        action.className="record-hours";
        action.textContent="Ver período";

        card.append(details,action);

        card.addEventListener("click", async () => {

            const date = parseKey(group.start);
            selectedDate = date;
            currentMonth = new Date(date.getFullYear(), date.getMonth(), 1);

            try {

                await carregarMesesCalendario(currentMonth);

                viewingAbsencePeriod = true;
                $("viewingPeriodLabel").textContent =
                    `${displayType(group.type)} · ${formatDate(parseKey(group.start))}` +
                    (group.start !== group.end
                        ? ` até ${formatDate(parseKey(group.end))}` : "");

                $("homeBackBar").classList.add("visible");
                showPage("homePage");
                renderAll();

            } catch (error) {

                showToast(error.message || "Não foi possível carregar este período.");

            }

        });

        list.appendChild(card);
    });

    if(!list.children.length){
        const empty=document.createElement("p");
        empty.className="empty";
        empty.textContent=$("absenceFilter").value==="all"
            ?"Nenhuma ausência cadastrada."
            :"Nenhum período encontrado para este tipo.";
        list.appendChild(empty);
    }
}

/* =========================================================
   10. MODAL DE EDIÇÃO DO DIA
========================================================= */

function populateDayTypes(){
    const select=$("dayType");
    select.innerHTML="";

    tiposDia.forEach(type=>{
        const option=document.createElement("option");
        option.value=type.value;
        option.textContent=type.label;
        select.appendChild(option);
    });
}

async function openModal(date = selectedDate) {

    try {

        await garantirMesCarregado(date);

        const data = getDay(date);

        $("formDate").value = dateKey(date);
        $("modalTitle").textContent = formatDate(date);
        $("dayType").value = data.type;
        $("plannedIn").value = data.plannedIn || "09:00";
        $("plannedOut").value = data.plannedOut || "17:30";
        $("dayNote").value = data.note || "";

        $("modalBackdrop").classList.add("open");

    } catch (error) {

        showToast(error.message || "Não foi possível carregar os dados deste dia.");

    }

}

function closeModal(){
    $("modalBackdrop").classList.remove("open");
}

document.addEventListener("keydown",event=>{
    if(event.key==="Escape" && $("modalBackdrop").classList.contains("open")){
        closeModal();
    }
});

$("closeModal").addEventListener("click",closeModal);
$("cancelModal").addEventListener("click",closeModal);

$("modalBackdrop").addEventListener("click",event=>{
    if(event.target===$("modalBackdrop"))closeModal();
});

$("dayForm").addEventListener("submit", async event => {

    event.preventDefault();

    const key = $("formDate").value;

    const oldData = days[key] || createDefaultDay();

    const newType = $("dayType").value;

    const registro = {

        ...oldData,

        type: newType,

        plannedIn: $("plannedIn").value,

        plannedOut: $("plannedOut").value,

        note: $("dayNote").value

    };

    if (newType !== "Trabalho") {

        registro.punchIn = null;
        registro.punchOut = null;

    }

    try {

        await salvarDiaNoBanco(key, registro);

        days[key] = registro;

        closeModal();

        renderAll();

        showToast("Dia atualizado com sucesso!");

    } catch (error) {

        const detalhes = error.dados?.detalhes;

        if (detalhes?.length) {

            alert(
                error.message +
                "\n\n" +
                detalhes.join("\n") +
                "\n\nO registro de ponto foi preservado."
            );

        } else {

            showToast(
                error.message || "Não foi possível salvar o dia."
            );

        }

    }

});

/* =========================================================
   11. SELEÇÃO DE PERÍODO NORMAL
========================================================= */

function openPeriodModal(type){
    periodType=type;
    periodStart=null;
    periodEnd=null;
    periodMonth=new Date(currentMonth);

    $("periodTitle").textContent=displayType(type);
    $("periodBackdrop").classList.add("open");

    renderPeriodCalendar();
    updatePeriodLabels();
}

function closePeriodModal(){
    $("periodBackdrop").classList.remove("open");
    periodType=null;
    periodStart=null;
    periodEnd=null;
}

function updatePeriodLabels(){
    $("periodStartLabel").textContent=periodStart
        ?formatDate(parseKey(periodStart)):"Não selecionado";

    $("periodEndLabel").textContent=periodEnd
        ?formatDate(parseKey(periodEnd)):"Não selecionado";

    $("savePeriod").disabled=!(periodStart&&periodEnd);

    $("periodHint").textContent=!periodStart
        ?"Selecione a data inicial."
        :!periodEnd
            ?"Agora selecione a data final."
            :"Período selecionado. Confirme para aplicar aos dias.";
}

function renderPeriodCalendar(){
    $("periodMonthTitle").textContent=
        `${meses[periodMonth.getMonth()]} ${periodMonth.getFullYear()}`;

    const grid=$("periodCalendar");
    grid.innerHTML="";

    ["SEG","TER","QUA","QUI","SEX","SÁB","DOM"].forEach(label=>{
        const el=document.createElement("span");
        el.className="period-weekday";
        el.textContent=label;
        grid.appendChild(el);
    });

    const first=new Date(periodMonth.getFullYear(),periodMonth.getMonth(),1);
    const offset=(first.getDay()+6)%7;
    const start=addDays(first,-offset);

    for(let i=0;i<42;i++){
        const date=addDays(start,i);
        const key=dateKey(date);
        const button=document.createElement("button");

        button.type="button";
        button.className="period-day";
        button.textContent=date.getDate();

        if(date.getMonth()!==periodMonth.getMonth())button.classList.add("muted");

        if(periodStart&&key===periodStart)button.classList.add("start");
        else if(periodEnd&&key===periodEnd)button.classList.add("end");
        else if(periodStart&&periodEnd){
            const min=periodStart<periodEnd?periodStart:periodEnd;
            const max=periodStart>periodEnd?periodStart:periodEnd;
            if(key>min&&key<max)button.classList.add("range");
        }

        button.addEventListener("click",()=>selectPeriodDate(key));
        grid.appendChild(button);
    }
}

function selectPeriodDate(key){
    if(!periodStart||(periodStart&&periodEnd)){
        periodStart=key;
        periodEnd=null;
    }else{
        periodEnd=key;

        if(periodEnd<periodStart){
            const temp=periodStart;
            periodStart=periodEnd;
            periodEnd=temp;
        }
    }

    updatePeriodLabels();
    renderPeriodCalendar();
}

function resetPeriodSelection(){
    periodStart=null;
    periodEnd=null;
    updatePeriodLabels();
    renderPeriodCalendar();
}

async function applyPeriod() {

    if (!periodStart || !periodEnd) return;

    const label = displayType(periodType);

    try {

        const resultado = await apiRequest("salvar_periodo.php", {

            method: "POST",

            body: JSON.stringify({

                inicio: periodStart,
                fim: periodEnd,
                tipo: periodType

            })

        });

        // Atualiza todos os meses atingidos pelo período.

        await recarregarPeriodo(periodStart, periodEnd);

        const start = parseKey(periodStart);

        selectedDate = new Date(start);

        currentMonth = new Date(
            start.getFullYear(),
            start.getMonth(),
            1
        );

        await carregarMesesCalendario(currentMonth);

        closePeriodModal();

        renderAll();

        if (resultado.ignorados?.length) {

            mostrarAlertaPontos(resultado.ignorados);

        }

        if (resultado.quantidade > 0) {

            showToast(
                `${label}: ${resultado.quantidade} dia(s) atualizado(s).`
            );

        } else {

            showToast(
                "Nenhuma data foi alterada. Todas já possuem registros de ponto."
            );

        }

    } catch (error) {

        showToast(error.message || "Não foi possível aplicar o período.");

    }

}

$("closePeriod").addEventListener("click",closePeriodModal);
$("cancelPeriod").addEventListener("click",closePeriodModal);
$("resetPeriod").addEventListener("click",resetPeriodSelection);
$("savePeriod").addEventListener("click",applyPeriod);

$("periodBackdrop").addEventListener("click",event=>{
    if(event.target===$("periodBackdrop"))closePeriodModal();
});

$("periodPrev").addEventListener("click",()=>{
    periodMonth.setMonth(periodMonth.getMonth()-1);
    renderPeriodCalendar();
});

$("periodNext").addEventListener("click",()=>{
    periodMonth.setMonth(periodMonth.getMonth()+1);
    renderPeriodCalendar();
});

/* =========================================================
   12. RECORRÊNCIA POR DIAS DA SEMANA
========================================================= */

function populateRecurringTypes(){
    const select=$("recurringType");
    select.innerHTML="";

    tiposDia.filter(type=>type.value!=="Trabalho").forEach(type=>{
        const option=document.createElement("option");
        option.value=type.value;
        option.textContent=type.label;
        select.appendChild(option);
    });

    select.value="F";
}

function openRecurringModal(){
    const today=new Date();
    const end=new Date(today.getFullYear(),today.getMonth()+2,today.getDate());

    $("recurringStart").value=dateKey(today);
    $("recurringEnd").value=dateKey(end);
    $("recurringType").value="F";

    document.querySelectorAll("#weekdayOptions input").forEach(input=>{
        input.checked=false;
    });

    $("recurringBackdrop").classList.add("open");
}

function closeRecurringModal(){
    $("recurringBackdrop").classList.remove("open");
}

function setWeekdays(values){
    document.querySelectorAll("#weekdayOptions input").forEach(input=>{
        input.checked=values.includes(Number(input.value));
    });
}

$("weekendPreset").addEventListener("click",()=>setWeekdays([6,0]));
$("weekdaysPreset").addEventListener("click",()=>setWeekdays([1,2,3,4,5]));
$("clearWeekdays").addEventListener("click",()=>setWeekdays([]));

$("openRecurring").addEventListener("click",openRecurringModal);
$("closeRecurring").addEventListener("click",closeRecurringModal);
$("cancelRecurring").addEventListener("click",closeRecurringModal);

$("recurringBackdrop").addEventListener("click",event=>{
    if(event.target===$("recurringBackdrop"))closeRecurringModal();
});

$("recurringForm").addEventListener("submit", async event => {

    event.preventDefault();

    const type = $("recurringType").value;

    const startValue = $("recurringStart").value;

    const endValue = $("recurringEnd").value;

    const selectedWeekdays = [
        ...document.querySelectorAll("#weekdayOptions input:checked")
    ].map(input => Number(input.value));

    if (!startValue || !endValue) {

        showToast("Informe as datas inicial e final.");
        return;

    }

    if (endValue < startValue) {

        showToast("A data final deve ser posterior à inicial.");
        return;

    }

    if (!selectedWeekdays.length) {

        showToast("Selecione pelo menos um dia da semana.");
        return;

    }

    try {

        const resultado = await apiRequest("salvar_recorrencia.php", {

            method: "POST",

            body: JSON.stringify({

                inicio: startValue,
                fim: endValue,
                tipo: type,
                diasSemana: selectedWeekdays

            })

        });

        // Atualiza todos os meses atingidos pela recorrência.

        await recarregarPeriodo(startValue, endValue);

        const start = parseKey(startValue);

        const label = displayType(type);

        closeRecurringModal();

        renderAll();

        if (resultado.ignorados?.length) {

            mostrarAlertaPontos(resultado.ignorados);

        }

        if (resultado.quantidade > 0) {

            showToast(
                `${label}: ${resultado.quantidade} dia(s) atualizado(s).`
            );

        } else {

            showToast(
                "Nenhuma data foi alterada. Todas já possuem registros de ponto."
            );

        }

    } catch (error) {

        showToast(error.message || "Não foi possível aplicar a recorrência.");

    }

});

/* =========================================================
   13. NAVEGAÇÃO
========================================================= */

$("backToAbsences").addEventListener("click",()=>{
    viewingAbsencePeriod=false;
    $("homeBackBar").classList.remove("visible");
    showPage("absencePage");
});

function showPage(pageId){
    if(pageId!=="homePage"&&viewingAbsencePeriod){
        viewingAbsencePeriod=false;
        $("homeBackBar").classList.remove("visible");
    }

    document.querySelectorAll(".page").forEach(page=>{
        page.classList.toggle("active",page.id===pageId);
    });

    document.querySelectorAll(".nav-item").forEach(button=>{
        button.classList.toggle("active",button.dataset.page===pageId);
    });

    if(pageId==="pointsPage")renderPoints();
}

document.querySelectorAll(".nav-item").forEach(button=>{
    button.addEventListener("click",()=>showPage(button.dataset.page));
});

/* =========================================================
   14. NAVEGAÇÃO DO CALENDÁRIO
========================================================= */

async function navegarCalendario(direcao) {

    currentMonth = new Date(
        currentMonth.getFullYear(),
        currentMonth.getMonth() + direcao,
        1
    );

    selectedDate = new Date(
        currentMonth.getFullYear(),
        currentMonth.getMonth(),
        1
    );

    try {

        await carregarMesesCalendario(currentMonth);
        renderAll();

    } catch (error) {

        showToast(error.message || "Não foi possível carregar o mês.");

    }

}

$("prevMonth").addEventListener("click", () => navegarCalendario(-1));
$("nextMonth").addEventListener("click", () => navegarCalendario(1));

/* =========================================================
   15. EXPORTAÇÃO E CONFIGURAÇÕES
========================================================= */

$("exportBtn").addEventListener("click",()=>window.print());


/* =========================================================
   16. ATUALIZAÇÃO DO CRONÔMETRO
========================================================= */

setInterval(()=>{
    if(dateKey(selectedDate)===dateKey(new Date()))updateTimer();
},1000);

/* =========================================================
   17. RENDERIZAÇÃO INICIAL
========================================================= */

function renderAll(){
    renderCalendar();
    renderSelectedDay();
    renderStats();
    renderPoints();
    renderAbsences();
}

async function inicializarAplicativo() {

    try {

        const hoje = new Date();

        // Carrega o mês atual e os meses vizinhos do calendário.

        await carregarMesesCalendario(hoje);

        // Carrega os registros históricos para alimentar os históricos
        // de pontos e ausências, inclusive de meses antigos.

        await carregarHistoricoCompleto();

        populateDayTypes();
        populateRecurringTypes();
        populateAbsenceFilter();

        renderAbsenceActions();
        renderLegend();

        $("pointsMonthPicker").value = monthValue(pointsMonth);

        $("summaryMonthPicker").value = monthValue(summaryMonth);

        renderAll();

    } catch (error) {

        console.error(error);

        showToast("Não foi possível carregar os dados do Alendário.");

    }

}

inicializarAplicativo();
