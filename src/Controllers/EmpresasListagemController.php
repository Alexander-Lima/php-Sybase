<?php
namespace Controller\Controllers;

use Controller\Classes\DefaultJsonResponse;
use Controller\Classes\DefaultXlsResponse;
use Controller\Service\EmpresasListagemService;
use Controller\Service\EmpresaService;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use Twig\Environment;

class EmpresasListagemController
{
    public function __construct(
        private ?EmpresasListagemService $listagemService,
        private ?EmpresaService $empresaService,
        private ?Environment $twig){}
    
    public function index(Request $request, Response $response, array $args) {
        $view = 
            $this->twig->render("/Empresas/index.html.twig",
            [
                "empresas" => $this->listagemService->getEmpresas(),
                "versao" => $this->listagemService->getVersao()
            ]);

        $response->getBody()->write($view);

        return $response;
    }

    public function getListXls(Request $request, Response $response, array $args) {
        $spreadSheet = $this->listagemService->getEmpresasXlsx();
 
        return DefaultXlsResponse::create($response, "{$_ENV["TMP_FILEPATH"]}/empresas.xlsx")
                ->saveToFile($spreadSheet)
                ->deleteAfter(true)
                ->build();
    }

    public function getECFListXls(Request $request, Response $response, array $args) {
        $spreadSheet = $this->listagemService->getEmpresasECFListXlsx($args['year']);

        return DefaultXlsResponse::create($response, "{$_ENV["TMP_FILEPATH"]}/empresas_ecf.xlsx")
                ->saveToFile($spreadSheet)
                ->deleteAfter(true)
                ->build();
    }

    public function getActivesListAsJson(Request $request, Response $response, array $args) {
        $filter = null;

        if(isset($args["status"])) {
            $status = strtoupper($args["status"]);

            $filter = function($objKey) use ($status){
                if($status == "ATIVA") {
                    return $objKey['STATUS DOMÍNIO'] == $status || $objKey['STATUS DOMÍNIO'] == "ATIVA-SEM MOV.";
                }
                
                return $objKey['STATUS DOMÍNIO'] == $status;
            };
        }

        return DefaultJsonResponse::create($response)
            ->isSuccessfull(true)
            ->withData($this->listagemService->getEmpresas(filter: $filter))
            ->build();
    }

    public function updateDetails(Request $request, Response $response, array $args) {
        $body = $request->getParsedBody();
        $id = $body['id'] ?? null;
        $details = $body['details'] ?? null;

        if(!($id && $details)) {
            return DefaultJsonResponse::create($response)
                ->withMessage("wrong parameters, supply id and message as json")
                ->isSuccessfull(false)
                ->build();
        }

        $success = $this->empresaService->updateComment($id, $details);

        if($success) {
            return DefaultJsonResponse::create($response)
                ->isSuccessfull(true)
                ->build();
        }

        return DefaultJsonResponse::create($response)
            ->isSuccessfull(false)
            ->withMessage("failed to update comment")
            ->build();
    }
}