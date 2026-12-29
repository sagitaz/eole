# Registo de alterações do Eole

## 0.4.1 (beta)

- Critérios: velocidade média máxima do vento de 20 km/h e rajada máxima de 25 km/h por predefinição, valores que podem ser alterados ou eliminados.
Os limites já introduzidos são mantidos.
- Painel: indicação «direção não avaliada» nos mapas das balizas sem direção favorável selecionada.
- Jeedom 4.6, no mínimo

## 0.4.0 (beta)

- Novo **painel**: um mapa por baliza (direção, vento médio, rajada, tendência, curva dos últimos 3
horas), seguido do detalhe com o histórico do vento e a rosa dos ventos.
- Nova secção **Critérios** no equipamento: orientações favoráveis, vento médio e rajada máxima. Estes
indicam a cor das cartas e o valor do novo comando **Condições**, utilizável num cenário.
- Histórico: o arquivo do Jeedom já não calcula a média das direções (350° e 10° davam 180°) e
regista a rajada máxima e a velocidade mínima do vento de cada hora. O histórico já arquivado não é corrigido.

## 0.3.2 (beta)

- Nova página **Saúde**: todos os sensores numa tabela, com o seu estado, a data da última medição,
o vento e a tensão da bateria. Os balizas com problemas estão na parte superior.
- Registos de depuração do OpenWindMap numa única linha por leitura.

## 0.3.1 (beta)

- Novo widget de bússola (painel de controlo e dispositivo móvel): direção, vento médio, rajada, valor mínimo, estado da baliza
e hora da medição, além da temperatura, humidade e pressão, no caso das balizas da FFVL que as medem.
A visualização padrão continua disponível («Modelo de widget» na configuração avançada).
- A humidade e a pressão FFVL são exibidas por predefinição quando surgem.
- Pesquisa de etiquetas: coluna «Informações» reduzida, botões e etiquetas numa única linha.

## 0.3.0 (beta)

- Nova rede: balizas da FFVL (ficheiros abertos do data.gouv.fr, Licença Aberta 2.0).
- Seleção da rede no equipamento; um mesmo número pode existir em ambas as redes.
- Pesquisa das 10 balizas mais próximas em ambas as redes simultaneamente.
- FFVL: temperatura, humidade, pressão, luminosidade e tensões, apenas se o sensor as medir.

## 0.2.0 (beta)

- Pesquisa das 10 balizas mais próximas, em torno da localização do Jeedom ou das coordenadas introduzidas.

## 0.1.0 (beta)

- Equipamento por baliza OpenWindMap, comandos que utilizam as chaves da API em tempo real, comando JSON em bruto.
- Uma etiqueta por equipamento: duplicação desativada, duplicados não permitidos.
- Leitura à medida que as medições são efetuadas (cron por minuto com salto), sem demónio.
- Versão do plugin apresentada na página de configuração.
- Requisitos: Jeedom 4.5, no mínimo; Debian 12, no mínimo.
