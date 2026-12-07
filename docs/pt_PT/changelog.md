# Registo de alterações do Eole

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
