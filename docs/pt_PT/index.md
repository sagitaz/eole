# Plugin Eole

Recupera os dados relativos à velocidade do vento medidos por uma baliza de uma destas duas redes:

- [OpenWindMap](https://www.openwindmap.org), rede cooperativa de balizas Windbird e Pioupiou;
- a [rede de balizas da FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre)
(Federação Francesa de Voo Livre), mais de 600 balizas nos locais de voo livre e de kitesurf ou nas suas proximidades.

Widget de bússola integrado, sem demónios, sem dependências.

## Requisitos prévios

- Jeedom 4.5 ou mais recente.
- Debian 12 ou mais recente.

## Configuração

1. Adicionar um equipamento.
2. Escolher a etiqueta:
   - ou através da **pesquisa**, que combina as duas redes: em torno da localização do Jeedom (Definições > Sistema > Configuração >
Informações) ou dados de contacto introduzidos manualmente, o plugin sugere as **10 etiquetas mais
entres**, da mais próxima à mais distante, com a respetiva distância, o seu estado e a última
medida. Ao clicar em **Selecionar**, a rede e o número são preenchidos. Um identificador já utilizado por outro equipamento é
está assinalada e não pode ser selecionada;
   - ou selecionando a **rede** e introduzindo o **número**: no caso do OpenWindMap, trata-se do número
no endereço da tag, por exemplo, `2057` para `openwindmap.org/windbird-2057`; para a FFVL,
é o identificador `idBalise`.
3. Guardar: os comandos são criados e é efetuada uma primeira leitura.

Um identificador (rede e número) só pode estar associado a **um único equipamento**: o registo é recusado se o número for
já utilizado, e a duplicação de equipamento está desativada.

## Comandos

### Comuns a ambas as redes

As medições de vento têm o mesmo «logicalId», independentemente da rede, para que os cenários e as aplicações
tratam-nas da mesma forma.

| Nome | logicalId | OpenWindMap | FFVL | Tipo | Unidade |
|---|---|---|---|---|---|
| Vento médio | `wind_speed_avg` | `measurements.wind_speed_avg` | `vitesseVentMoy` | numérico, histórico, `WIND_SPEED` | km/h |
| Rafale | `wind_speed_max` | `measurements.wind_speed_max` | `vitesseVentMax` | numérico, histórico | km/h |
| Velocidade mínima do vento | `wind_speed_min` | `measurements.wind_speed_min` | `vitesseVentMin` | numérico, histórico | km/h |
| Direção do vento | `wind_heading` | `measurements.wind_heading` | `directVentMoy` | numérico, histórico, `WIND_DIRECTION` | ° |
| Data da medição | `measurements_date` | `measurements.date` | `date` | texto | |
| Condições | `condições` | calculada | calculada | texto: `favorável`, `limite`, `desfavorável` ou `desconhecido` | |
| Nome da etiqueta | `name` | `meta.name` | `nome` | texto | |
| Latitude / Longitude | `latitude` / `longitude` | `location.latitude` / `.longitude` | `latitude` / `longitude` | numérico | ° |
| JSON | `json` | resposta bruta da API | registo bruto da baliza | texto | |
| Atualizar | `refresh` | | | ação | |

### Apenas OpenWindMap

| Nome | logicalId | Chave JSON | Tipo | Unidade |
|---|---|---|---|---|
| Tag em linha | `state` | `status.state` (`on` = 1) | binário, com registo histórico | |
| Qualidade de rádio | `snr` | `status.snr` | digital | dB |
| Data do estado | `status_date` | `status.date` | texto | |
| Posição GPS válida | `location_success` | `location.success` | binário | |
| Precisão do GPS (HDOP) | `hdop` | `location.hdop` | digital | |
| Data da localização | `location_date` | `location.date` | texto | |

A velocidade média do vento, a velocidade mínima e as rajadas são calculadas pela baliza com base nos 4 minutos que antecedem a medição.
`measurements.pressure` não é incluído: a API devolve sempre um valor vazio.

### Apenas FFVL

Os logicalId correspondem às chaves dos ficheiros FFVL. As medições marcadas como «se medidas» não são criadas
apenas na primeira leitura que as contém, uma vez que nem todas as etiquetas as enviam.

| Nome | logicalId | Tipo | Unidade |
|---|---|---|---|
| Direção instantânea | `directVentInst` | digital, com registo histórico, se medida | ° |
| Temperatura | `temperature` | numérica, com histórico, `TEMPERATURE`, se medida | °C |
| Humidade | `hidrometria` | digital, com histórico, `HUMIDITY`, se medida | % |
| Pressão | `pressão` | digital, com histórico, `PRESSURE`, se medida | hPa |
| Luminosidade | `luminosite` | digital, se medida | desconhecida |
| Luminosidade (0-100) | `LUM` | digital, se medida | % |
| Tensão do painel solar | `u_sol` | digital, se medida | V |
| Tensão da bateria | `u_bat` | digital, com registo histórico, se medida | V |
| Altitude | `altitude` | numérica | m |
| Departamento | `departamento` | texto | |
| Tipo de estação | `station_type` | texto (ADISON, HOLFUY…) | |
| Em manutenção | `en_maintenance` | binário, com histórico | |

- As tensões são apresentadas em milivolts (por exemplo, `12800`); o plugin converte-as em volts (12,8 V).
- Os dados de contacto dos responsáveis pelas balizas presentes no ficheiro `balises.json` (nome, telefone, e-mail) não
não são guardadas nem apresentadas pelo plugin.
- Os balizas FFVL do tipo OPENWINDMAP não têm registo FFVL: a pesquisa apresenta-as na rede
OpenWindMap.

Em ambas as redes, a indicação mostra **de onde vem** o vento (0° = norte). As datas são convertidas
no fuso horário do Jeedom, e os valores são registados à hora da medição, e não à hora da leitura.

## Widget

O plugin tem o seu próprio widget, tanto no painel de controlo como na versão móvel:

- uma **bússola** cuja seta indica a direção do vento: um vento de norte (0°) indica uma
seta que parte do norte e aponta para o sul;
- o **vento médio**, em termos gerais, a direção indicada claramente e em graus (por exemplo, `NNE 22°`), a **rajada** e o
**vento mínimo**;
- para os localizadores FFVL, a **temperatura**, a **humidade** e a **pressão**, caso o localizador as meça
e se o comando estiver visível;
- o **estado** do baliza (online/offline para o OpenWindMap, em funcionamento/em manutenção para o
FFVL) e a **hora da medição**. Esta fica a laranja e a seta esbate-se quando a última
A medição já dura há mais de 30 minutos.

Os valores são atualizados em tempo real, sem necessidade de recarregar a página. Para voltar à visualização padrão de
Jeedom (um mosaico por comando), desmarcar **Modelo de widget** na configuração avançada de
o equipamento.

## Critérios de ventilação

O separador **Critérios** do equipamento indica o vento adequado para este balizador:

- as **direções favoráveis**, de onde deve vir o vento;
- o **velocidade média máxima do vento**, 20 km/h por predefinição;
- a **rajada máxima**, 25 km/h por predefinição.

Os valores predefinidos constituem um ponto de partida prudente para o parapente, a adaptar ao seu nível e às suas
prática (o kitesurf requer frequentemente mais vento) e do local. As direções dependem
de cada local: enquanto nenhuma for selecionada, apenas a intensidade do vento é avaliada e o painel indica-a.

Um critério deixado em branco é ignorado. O critério com pior classificação determina o valor do comando **Condições**:

| Valor | Cor | Significado |
|---|---|---|
| `favorável` | verde | Todos os critérios são cumpridos |
| `limite` | laranja | Direção num setor vizinho, ou vento a mais de 80 % do valor máximo |
| `desfavorável` | vermelho | Pelo menos um critério não foi cumprido |
| `desconhecido` | cinzento | Sem critérios ou medição demasiado antiga (ver a página Saúde) |

Estes valores nunca são traduzidos: um cenário pode, por exemplo, ser acionado quando o comando passa para
`favorável`. Trata-se de uma ajuda à leitura, que não substitui o seu julgamento no local.

## Painel

O painel mostra a velocidade do vento de todas as balizas ativas. Abre-se através do botão **Painel** na página do
plugin. Para o adicionar ao menu Início, marque a opção de exibição do painel do ambiente de trabalho nas definições do
plug-in. Está acessível a todos os utilizadores, de acordo com os seus direitos em cada equipamento.

- **Um mapa por baliza**: direção, vento médio, rajadas, curva das últimas 3 horas e cor consoante
os critérios. A tendência compara os últimos 30 minutos com a hora anterior; mantém-se estável abaixo
com uma diferença de 3 km/h.
- **Detalhes**: ao clicar num mapa, para 3 h, 12 h, 24 h ou 7 dias: vento médio, intervalo entre o mínimo e
rajada, direção e rosa dos ventos (em verde, as direções favoráveis).

O painel utiliza o histórico do Jeedom: os comandos relativos ao vento devem continuar a ser registados. Para além de
Durante algumas horas, o Jeedom guarda apenas um valor por hora para as velocidades.

## Página de Saúde

O botão **Saúde** na página do plugin apresenta todas as etiquetas numa tabela, com as que apresentam problemas em
parte superior: rede, número, estado, data da última medição, velocidade média do vento, rajada, direção e, no caso das balizas
FFVL que a medem, tensão da bateria.

| Estado | Significado |
|---|---|
| OK | A última medição é recente |
| Atrasado | Última medição com mais de 15 minutos (OpenWindMap) ou 30 minutos (FFVL) |
| Silenciosa | Última medição há mais de uma hora, nenhuma medição recebida ou baliza declarada como offline pelo OpenWindMap |
| Em manutenção | Manutenção comunicada pela FFVL |
| Não configurada | Não há nenhum número de etiqueta no equipamento |
| Desativada | Equipamento desativado no Jeedom |

O intervalo é maior para a FFVL, uma vez que os seus registos já têm 10 a 15 minutos quando são publicados.

- Se a última leitura falhar, aparece um triângulo ao lado do estado: ao passar o cursor por cima, é apresentado o erro.
- Ao clicar no nome, o equipamento é aberto.
- O botão no final da linha reenvia a etiqueta, no máximo uma vez por minuto no OpenWindMap.

Ao abrir a página, não são chamadas as APIs: são apresentados os últimos valores conhecidos do Jeedom.

## Atualização

- **OpenWindMap**: o cron do plugin é executado a cada minuto, mas só acede à API quando há uma nova
A medição está a ser aguardada (4 minutos após a anterior). Todas as medições são lidas, com um atraso de um
no máximo um minuto, e o limite de uma chamada por minuto e por baliza solicitado pelo OpenWindMap é respeitado.
Se o baliza deixar de transmitir, as chamadas tornam-se mais espaçadas (a cada 5 minutos após 15 minutos de silêncio,
a cada 15 minutos após uma hora).
- **FFVL**: o ficheiro `releves.json`, atualizado a cada 5 minutos, é descarregado apenas uma vez a cada
5 minutos para todas as balizas da FFVL. O ficheiro `balises.json` (nomes, posições) é mantido em cache durante um dia.
- A lista de tags do OpenWindMap, utilizada pela pesquisa, é mantida em cache durante uma hora.

## Agradecimentos e plugin PiouPiou

Obrigado ao **theju**, que criou o plugin **PiouPiou**, o primeiro a incluir as etiquetas de vento deste
rede no Jeedom.

Este plugin deixou de ser atualizado desde 2021 e já não pode ser instalado. Desde a falência do seu fabricante, o
A rede Pioupiou foi adquirida pela cooperativa OpenWindMap, que também lançou os balizas Windbird. Eole
assume o comando: utiliza a API atual do OpenWindMap e gere tanto os marcadores antigos
Que maravilha, os Windbird!

## Licença de utilização dos dados

- Dados sobre o vento (c) colaboradores da rede eólica OpenWindMap <https://www.openwindmap.org>, sob
[Licença Comunitária](https://api.openwindmap.org/data-licensing).
  
- Dados da FFVL: Federação Francesa de Voo Livre, conjunto de dados
[Rede de balizas meteorológicas da FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre),
sob a [Licença Aberta 2.0](https://www.etalab.gouv.fr/licence-ouverte-open-licence/).
